# Vincolo architetturale permanente per MCU e Technical Agent

Requisito obbligatorio per ogni futura modifica a MCU e per ogni integrazione che ne invoca le operazioni.

## 1. Principio fondamentale

WP Master Updater (MCU) deve rispettare il principio del minimo impatto possibile sui siti WordPress sui quali è installato.

La presenza di MCU non deve causare rallentamenti, consumi significativi di CPU o RAM, incremento del carico sul database o peggioramenti delle prestazioni durante il normale funzionamento del sito.

Questo requisito ha priorità assoluta rispetto a qualsiasi funzionalità presente o futura.

Qualora una funzionalità non possa essere implementata rispettando tale principio, deve essere riprogettata, trasferita su Commander oppure esclusa.

## 2. Operatività esclusivamente su richiesta

Le operazioni potenzialmente impattanti devono essere eseguite esclusivamente in conseguenza di:

- Un'azione volontaria dell'amministratore all'interno di MCU.
- Un'azione volontaria dell'operatore da remoto tramite Commander.
- Una procedura esplicitamente autorizzata dall'operatore, limitata nel tempo, nell'ambito e nel consumo di risorse.

Non introdurre nuove attività automatiche periodiche sui siti WordPress per supportare il Technical Agent.

Le funzionalità automatiche preesistenti di MCU non devono essere ampliate, rese più frequenti o appesantite implicitamente.

## 3. Divieti durante il normale funzionamento

Durante una normale richiesta frontend, backend, AJAX, REST API o WooCommerce non riconducibile a un'operazione esplicitamente richiesta, le nuove funzionalità non devono introdurre:

- Query aggiuntive al database.
- Scritture nel database.
- Nuove opzioni autoload.
- Chiamate HTTP esterne.
- Scansioni del filesystem.
- Scansioni della libreria multimediale.
- Raccolta di informazioni diagnostiche.
- Monitoraggio delle risorse CSS e JavaScript.
- Elaborazioni statistiche.
- Telemetria.
- Logging delle normali richieste.
- Elaborazioni AI.
- Generazione di snapshot.
- Controlli ricorrenti sullo stato del sito.
- Nuovi task WP-Cron periodici.
- Script o fogli di stile aggiuntivi nel frontend.
- Avvio di sessioni PHP.
- Caricamento non necessario di classi e librerie.
- Buffering o manipolazione dell'output HTML.

Evitare anche controlli apparentemente innocui che, moltiplicati per migliaia di richieste, possano generare un impatto significativo.

## 4. Separazione architetturale

Commander deve essere responsabile di:

- Orchestrazione.
- Pianificazione.
- Elaborazione AI.
- Analisi dei risultati.
- Persistenza dello storico.
- Confronto delle misurazioni.
- Gestione delle sessioni.
- Scheduling delle operazioni autorizzate.
- Monitoraggio esterno.
- Elaborazione degli screenshot.
- Gestione dei provider esterni.
- Valutazione delle regressioni.
- Generazione dei report.

MCU deve essere esclusivamente un esecutore leggero delle operazioni WordPress che richiedono necessariamente accesso locale.

Non trasferire sui siti WordPress elaborazioni che possono essere eseguite centralmente.

## 5. Caricamento condizionale

Tutte le eventuali nuove funzionalità MCU devono utilizzare un'architettura lazy-loading.

Il relativo codice deve essere caricato soltanto quando viene effettivamente richiesta l'operazione corrispondente.

Non inizializzare globalmente servizi, oggetti, dipendenze o moduli diagnostici.

Limitare il bootstrap ordinario al minimo strettamente necessario per il funzionamento del plugin.

## 6. Controllo delle operazioni autorizzate

Anche le operazioni volontariamente avviate devono essere progettate per ridurre al minimo l'impatto.

Prevedere, dove applicabile:

- Elaborazione a blocchi.
- Limiti temporali.
- Limiti di memoria.
- Paginazione.
- Lock per sito.
- Prevenzione delle operazioni concorrenti.
- Timeout.
- Interruzione controllata.
- Limiti al numero di record elaborati.
- Prevenzione delle richieste duplicate.
- Possibilità di annullamento.
- Rilascio delle risorse al termine dell'operazione.

Anche i test esterni avviati da Commander, Browserless e PageSpeed devono rispettare limiti di frequenza e concorrenza per evitare di sovraccaricare il sito analizzato.

Non presumere che tutti i siti dispongano di risorse server abbondanti.

Considerare hosting condivisi, ecommerce con decine di migliaia di prodotti, database di grandi dimensioni e siti con traffico elevato.

## 7. Verifica delle prestazioni

La verifica dell'impatto prestazionale è un criterio obbligatorio di accettazione di ogni futura modifica a MCU.

Confrontare almeno tre configurazioni:

A. WordPress senza MCU attivo.

B. WordPress con la versione stabile precedente di MCU.

C. WordPress con la nuova versione di MCU.

Misurare, in condizioni equivalenti e con campioni ripetuti:

- Numero di query al database.
- Tempo complessivo delle query.
- Query duplicate.
- Tempo di esecuzione PHP.
- TTFB.
- Picco di memoria.
- Chiamate HTTP esterne.
- Scritture nel database.
- File PHP caricati.
- Task WP-Cron registrati.
- Dimensione delle opzioni autoload.
- Script e CSS caricati.
- Errori, warning e notice PHP.

Effettuare verifiche su:

- Homepage.
- Pagine interne.
- Archivi.
- Area amministrativa.
- Richieste AJAX.
- REST API.
- Schede prodotto WooCommerce.
- Archivi prodotti.
- Carrello e checkout, in ambiente di test.

Distinguere chiaramente l'overhead preesistente di MCU dall'eventuale overhead introdotto dalle nuove funzionalità.

L'assenza di nuove query, scritture, chiamate esterne, risorse frontend e attività periodiche non autorizzate deve essere verificata esplicitamente.

Per tempi di esecuzione e memoria, utilizzare soglie motivate e misurazioni ripetute, distinguendo le regressioni reali dalla normale variabilità.

## 8. Blocco delle release

Una regressione prestazionale attribuibile alle nuove funzionalità MCU deve essere considerata un problema bloccante.

Non procedere con il rilascio finché la regressione non è stata eliminata.

Non considerare accettabile un peggioramento soltanto perché limitato a pochi millisecondi o a poche query per richiesta.

Valutare l'effetto cumulativo su siti con traffico elevato.

Non dichiarare superati test prestazionali non effettivamente eseguiti.

## Priorità

Le prestazioni, la stabilità e la disponibilità dei siti dei clienti hanno sempre priorità rispetto alle funzionalità di MCU, Commander e del Technical Agent. Nessuna funzionalità giustifica un peggioramento del normale funzionamento dei siti gestiti.
