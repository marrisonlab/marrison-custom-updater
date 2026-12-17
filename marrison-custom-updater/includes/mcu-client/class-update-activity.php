<?php
namespace MarrisonCustomUpdater\MaintenanceClient;

/** Projects retained update logs into a fixed schema. Loaded only for signed exports. */
final class Update_Activity {
	private const COUNTS = array(
		'updated_plugins_count', 'updated_themes_count', 'updated_translations_count',
		'failed_updates_count', 'skipped_updates_count',
	);

	public static function read( $parameters ) {
		if ( ! is_array( $parameters ) ) {
			return null;
		}
		$from = filter_var( $parameters['from_ts'] ?? null, FILTER_VALIDATE_INT );
		$until = filter_var( $parameters['until_ts'] ?? null, FILTER_VALIDATE_INT );
		if ( ! $from || ! $until || $until <= $from || $until > 253402300799 ) {
			return null;
		}

		$zone = wp_timezone();
		$first = wp_date( 'Y-m', $from, $zone );
		$last = wp_date( 'Y-m', $until - 1, $zone );
		$files = glob( WP_CONTENT_DIR . '/marrison-updater-logs/mcu-update-????-??.log' );
		$warnings = array();
		if ( false === $files ) {
			$files = array();
			$warnings['log_read_error'] = true;
		}
		$run_sources = $direct_runs = $months = $records = array();
		if ( $files && basename( $files[0] ) > 'mcu-update-' . $first . '.log' ) {
			$warnings['range_predates_retained_logs'] = true;
		}
		$bytes = 0;
		$deadline = microtime( true ) + 4;
		foreach ( $files as $file ) {
			if ( ! preg_match( '/^mcu-update-(\d{4}-\d{2})\.log$/D', basename( $file ), $match )
				|| $match[1] < $first || $match[1] > $last ) {
				continue;
			}
			$handle = is_link( $file ) || ! is_file( $file ) ? false : @fopen( $file, 'rb' );
			if ( false === $handle ) {
				$warnings['log_read_error'] = true;
				continue;
			}
			$months[] = $match[1];
			while ( ( $line = fgets( $handle, 65537 ) ) !== false ) {
				$bytes += strlen( $line );
				if ( $bytes > 32 * 1024 * 1024 || microtime( true ) > $deadline || count( $records ) >= 5000 ) {
					$warnings['scan_limit_reached'] = true;
					fclose( $handle );
					break 2;
				}
				// Skip a single oversized or incomplete line without treating its fragments as records.
				if ( substr( $line, -1 ) !== "\n" ) {
					$warnings['log_line_incomplete'] = true;
					while ( ! feof( $handle ) && ( $tail = fgets( $handle, 65537 ) ) !== false ) {
						$bytes += strlen( $tail );
						if ( $bytes > 32 * 1024 * 1024 || microtime( true ) > $deadline ) {
							$warnings['scan_limit_reached'] = true;
							fclose( $handle );
							break 3;
						}
						if ( substr( $tail, -1 ) === "\n" ) {
							break;
						}
					}
					continue;
				}
				$entry = json_decode( $line, true );
				if ( ! is_array( $entry ) ) {
					$warnings['log_line_invalid'] = true;
					continue;
				}
				$event = $entry['event'] ?? '';
				$context = $entry['context'] ?? array();
				if ( ! is_array( $context ) ) {
					continue;
				}
				$run = self::identifier( $entry['run_id'] ?? '' );
				if ( $event === 'scheduled_updates_started' && $run !== '' ) {
					$run_sources[$run] = self::scheduled_source( $context['source'] ?? '' );
					continue;
				}
				$record = self::record( $event, $context, $entry['level'] ?? '' );
				if ( $record === null ) {
					continue;
				}
				if ( $run !== '' && $event === 'update_activity_finished' && $record['source'] === 'commander' ) {
					$direct_runs[$run] = true;
				}

				$timestamp = (int) ( $entry['timestamp'] ?? 0 );
				if ( ! $timestamp && is_string( $entry['time'] ?? null ) ) {
					$date = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $entry['time'], $zone );
					$timestamp = $date ? $date->getTimestamp() : 0;
				}
				if ( $timestamp >= $from && $timestamp < $until ) {
					$records[] = $record + array( 'run_id' => $run, 'occurred_at' => gmdate( DATE_ATOM, $timestamp ), '_event' => $event );
				}
			}
			if ( ! feof( $handle ) ) {
				$warnings['log_read_error'] = true;
			}
			fclose( $handle );
		}

		$activities = array();
		foreach ( $records as $record ) {
			$run = $record['run_id'];
			if ( $record['_event'] === 'update_operation_finished' && isset( $direct_runs[$run] ) ) {
				continue;
			}
			if ( $record['source'] === 'unknown' ) {
				$record['source'] = $run_sources[$run] ?? 'unknown';
			}
			unset( $record['_event'] );
			$activities[] = $record;
		}
		return array( 'activities' => $activities, 'log_months' => $months, 'warnings' => array_keys( $warnings ) );
	}

	private static function record( $event, array $context, $level ) {
		$operation = $context['operation'] ?? '';
		$source = $context['source'] ?? 'unknown';
		$status = $context['status'] ?? '';
		$granularity = 'item';
		$details = $context;
		if ( $event === 'scheduled_updates_finished' ) {
			$operation = 'update_all';
			$source = isset( $context['source'] ) ? self::scheduled_source( $source ) : 'unknown';
			$granularity = 'run';
			$status = $status === 'error' ? 'failed' : $status;
		} elseif ( $event === 'cron_log_interrupted_closed' ) {
			$operation = 'update_all';
			$details = is_array( $context['context'] ?? null ) ? $context['context'] : array();
			$source = self::scheduled_source( $details['source'] ?? '' );
			$status = 'failed';
			$granularity = 'run';
		} elseif ( $event === 'update_operation_finished' ) {
			$legacy = array(
				'private_plugin_update' => 'update_plugin', 'private_theme_update' => 'update_theme',
				'self_update' => 'update_plugin', 'commander_official_plugin_update' => 'update_plugin',
				'commander_official_theme_update' => 'update_theme',
			);
			if ( ! is_string( $operation ) || ! isset( $legacy[$operation] ) ) {
				return null;
			}
			$details = is_array( $context['context'] ?? null ) ? $context['context'] : array();
			if ( $operation === 'self_update' ) {
				$details['slug'] = 'marrison-custom-updater';
			}
			$source = strpos( $operation, 'commander_' ) === 0 ? 'commander' : ( $details['source'] ?? 'unknown' );
			$operation = $legacy[$operation];
			$status = $level === 'error' ? 'failed' : 'completed';
		} elseif ( $event !== 'update_activity_finished' ) {
			$failures = array(
				'official_plugin_update_failed' => 'update_plugin',
				'official_plugin_update_returned_false' => 'update_plugin',
				'official_plugins_bulk_failed' => 'update_plugin',
				'official_themes_bulk_failed' => 'update_theme',
				'translations_update_failed' => 'update_translations',
			);
			if ( ! is_string( $event ) || ! isset( $failures[$event] ) ) {
				return null;
			}
			$operation = $failures[$event];
			$source = 'mcu_manual';
			$status = 'failed';
			$granularity = $operation === 'update_plugin' && isset( $details['file'] ) ? 'item' : 'run';
		}
		if ( ! in_array( $operation, array( 'update_all', 'update_plugin', 'update_theme', 'update_translations', 'update_core' ), true ) ) {
			return null;
		}
		if ( $operation === 'update_translations' ) {
			$granularity = 'run';
		}

		$record = array(
			'source' => in_array( $source, array( 'commander', 'commander_cron', 'mcu_manual', 'mcu_scheduled' ), true ) ? $source : 'unknown',
			'operation' => $operation,
			'granularity' => $granularity,
			'status' => in_array( $status, array( 'completed', 'skipped', 'failed' ), true ) ? $status : 'unknown',
			'evidence' => $event === 'update_activity_finished' ? 'update_event' : 'retained_update_log',
		);
		foreach ( array( 'job_id', 'file', 'slug', 'current_version', 'new_version', 'installed_version', 'error_code' ) as $field ) {
			$value = self::identifier( $details[$field] ?? '' );
			if ( $value !== '' ) {
				$record[$field] = $value;
			}
		}
		foreach ( array_merge( self::COUNTS, array( 'step' ) ) as $field ) {
			if ( isset( $details[$field] ) && is_int( $details[$field] ) && $details[$field] >= 0 ) {
				$record[$field] = $details[$field];
			}
		}
		return $record;
	}

	private static function identifier( $value ) {
		return is_string( $value ) && preg_match( '~^[a-zA-Z0-9._+/ -]{1,160}$~D', $value ) ? $value : '';
	}

	private static function scheduled_source( $source ) {
		return $source === 'master' ? 'commander_cron' : 'mcu_scheduled';
	}
}
