-- Interrogazioni sui messaggi arrivati dai moduli quattroemme.
--
-- DOVE STANNO I DATI
--
-- Nelle tabelle di WordPress, non in una tabella nostra:
--
--   wp_posts     una riga per messaggio, con post_type = 'emme_invio'.
--                Titolo (nome e indirizzo di chi ha scritto), data, stato.
--   wp_postmeta  il contenuto, in cinque chiavi collegate a quella riga:
--                  _emme_campi          etichetta e valore di ogni campo
--                  _emme_email          l'indirizzo di chi ha scritto
--                  _emme_modulo         quale modulo l'ha mandato
--                  _emme_pagina         da quale pagina
--                  _emme_conservazione  dopo quanti giorni si cancella
--
-- Il prefisso `wp_` cambia da sito a sito: si legge in wp-config.php, riga
-- `$table_prefix`.
--
-- ATTENZIONE A `_emme_campi`: e' un **array PHP serializzato**, cioe' una
-- stringa come `a:5:{i:0;a:3:{s:6:"chiave";s:4:"nome";...`. Con SQL si legge
-- come testo ma non ci si filtra dentro in modo affidabile: un LIKE su un
-- indirizzo di posta pesca anche i messaggi di ALTRI in cui quell'indirizzo
-- e' solo nominato nel testo. E' esattamente l'errore che il controllo di
-- sicurezza ha trovato l'11/11/2026 nella ricerca per la privacy.
-- Per cercare per persona si usa `_emme_email`, che e' scritto in chiaro.
--
-- COME SI LANCIANO, su un sito di Local, senza installare niente:
--
--   Local -> il sito -> scheda Database -> «Open Adminer»
--
-- oppure dalla riga di comando, con il client che Local porta con se'
-- (la porta e l'utente stanno nella stessa scheda Database):
--
--   & "$env:APPDATA\Local\lightning-services\mysql-8.4.0+2\bin\win64\bin\mysql.exe" `
--       -h 127.0.0.1 -P <porta> -u root -p --default-character-set=utf8mb4 --table local
--
-- Su un sito vero: phpMyAdmin da Plesk o da cPanel.
--
-- Provate l'11/11/2026 su un sito di prova.


-- 1. L'ELENCO, con l'indirizzo, il modulo e la pagina di provenienza.
SELECT
    p.ID,
    p.post_date                        AS arrivato,
    p.post_title                       AS da,
    MAX(CASE WHEN m.meta_key = '_emme_email'         THEN m.meta_value END) AS email,
    MAX(CASE WHEN m.meta_key = '_emme_modulo'        THEN m.meta_value END) AS modulo,
    MAX(CASE WHEN m.meta_key = '_emme_pagina'        THEN m.meta_value END) AS pagina,
    MAX(CASE WHEN m.meta_key = '_emme_conservazione' THEN m.meta_value END) AS giorni
FROM wp_posts p
LEFT JOIN wp_postmeta m ON m.post_id = p.ID
WHERE p.post_type = 'emme_invio'
  AND p.post_status = 'publish'
GROUP BY p.ID, p.post_date, p.post_title
ORDER BY p.post_date DESC;


-- 2. QUANTI NE ARRIVANO AL GIORNO.
SELECT DATE(post_date) AS giorno, COUNT(*) AS quanti
FROM wp_posts
WHERE post_type = 'emme_invio' AND post_status = 'publish'
GROUP BY DATE(post_date)
ORDER BY giorno DESC;


-- 3. TUTTI I MESSAGGI DI UNA PERSONA.
-- Indirizzo esatto, non LIKE: vedi la nota in cima.
SELECT p.ID, p.post_date, p.post_title
FROM wp_posts p
JOIN wp_postmeta m ON m.post_id = p.ID
WHERE p.post_type = 'emme_invio'
  AND m.meta_key = '_emme_email'
  AND m.meta_value = 'qualcuno@example.com';


-- 4. QUELLI SCADUTI, cioe' quelli che la pulizia quotidiana cancellera'.
-- Serve a controllare che la conservazione stia funzionando: se questa
-- interrogazione torna righe vecchie di giorni, l'appuntamento quotidiano di
-- WordPress non sta girando (succede sui siti con poche visite).
SELECT p.ID, p.post_date, m.meta_value AS giorni
FROM wp_posts p
JOIN wp_postmeta m ON m.post_id = p.ID AND m.meta_key = '_emme_conservazione'
WHERE p.post_type = 'emme_invio'
  AND m.meta_value + 0 > 0
  AND p.post_date < DATE_SUB(NOW(), INTERVAL m.meta_value + 0 DAY);


-- 5. IL CONTENUTO GREZZO di un messaggio, per guardarlo.
-- Si legge a fatica, ed e' il motivo della nota in cima: per leggerlo
-- davvero ci sono la schermata «Messaggi dai moduli» e lo scarico in CSV.
SELECT meta_value
FROM wp_postmeta
WHERE post_id = 165 AND meta_key = '_emme_campi';
