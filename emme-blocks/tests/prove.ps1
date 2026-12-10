# Lancia tutte le prove del plugin.
#
# Uso, dalla cartella del progetto:
#   powershell -ExecutionPolicy Bypass -File emme-blocks\tests\prove.ps1
#
# Trova da solo il PHP fornito da Local: non serve avere PHP installato nel
# sistema. Se Local non c'e', lo dice e si ferma.

$ErrorActionPreference = 'Stop'

function Trova-Php {
    # Prima il PHP di sistema, se c'e'.
    $diSistema = Get-Command php -ErrorAction SilentlyContinue
    if ( $diSistema ) { return $diSistema.Source }

    # Altrimenti il piu' recente fra quelli di Local.
    $cartella = Join-Path $env:APPDATA 'Local\lightning-services'
    if ( -not ( Test-Path $cartella ) ) { return $null }

    $candidati = Get-ChildItem -Path $cartella -Directory -Filter 'php-*' |
        Sort-Object Name -Descending |
        ForEach-Object { Join-Path $_.FullName 'bin\win64\php.exe' } |
        Where-Object { Test-Path $_ }

    return $candidati | Select-Object -First 1
}

$php = Trova-Php

# --- le estensioni che servono alle prove ---------------------------------
#
# Il PHP di Local chiamato da riga di comando non carica nessun php.ini,
# quindi niente estensioni: le prove sulla firma dei pacchetti si
# saltavano, e una prova che si salta sembra verde senza aver provato
# niente. L'estensione sodium sta accanto all'eseguibile, e si carica con
# due parametri senza bisogno che Local sia acceso.
#
$estensioni = @()

if ( $php ) {
    $ext = Join-Path ( Split-Path $php -Parent ) 'ext'

    if ( Test-Path ( Join-Path $ext 'php_sodium.dll' ) ) {
        $estensioni = @( '-d', "extension_dir=$ext", '-d', 'extension=sodium' )
    }
}

if ( -not $php ) {
    Write-Output 'PHP non trovato: serve Local installato, oppure PHP nel PATH.'
    exit 2
}

Write-Output "PHP in uso: $php"
Write-Output ''

$falliti = 0

# I CONTROLLI CHE NON SI SONO POTUTI FARE SI CONTANO.
#
# Fino al 10/12/2026 un controllo che non poteva girare - niente Chrome,
# niente WordPress su disco - stampava una riga e spariva dal conto: la
# batteria chiudeva lo stesso con «Tutte le prove passate» e uscita zero, con
# 35 prove in meno. E' esattamente il guasto che il progetto teme di piu':
# una prova che non gira conta zero fallite, cioe' sembra verde.
#
# Adesso si contano a parte e cambiano il verdetto. Tre uscite:
#   0  tutto fatto e tutto passato
#   1  qualcosa e' fallito
#   2  niente e' fallito, ma qualcosa non si e' potuto provare
$saltati = 0

foreach ( $prova in Get-ChildItem -Path $PSScriptRoot -Filter 'prove-*.php' | Sort-Object Name ) {
    & $php @estensioni $prova.FullName
    if ( $LASTEXITCODE -ne 0 ) { $falliti++ }
}

# Confronto fra i due generatori: il PHP produce il CSS di tutti i casi, il
# JavaScript fa lo stesso, e si confrontano carattere per carattere. E' la
# prova che l'anteprima nell'editor non mente.
$node = Get-Command node -ErrorAction SilentlyContinue

if ( $node ) {
    # Il controllo dei DIFETTI del JavaScript: solo le regole che trovano
    # codice che si rompe eseguendolo, non la formattazione. L'11/11/2026 una
    # di queste - un nome che ne copriva un altro - avrebbe evitato che ogni
    # campo del modulo comparisse nell'editor come «This block has encountered
    # an error». Vedi strumenti/eslint-difetti.config.mjs.
    $progetto = Split-Path $PSScriptRoot -Parent

    Push-Location $progetto
    & npx --no-install eslint --config strumenti/eslint-difetti.config.mjs src shared strumenti banco
    $esitoLint = $LASTEXITCODE
    Pop-Location

    if ( $esitoLint -ne 0 ) {
        Write-Output 'Controllo dei difetti del JavaScript: NO'
        $falliti++
    }
    else {
        Write-Output 'Controllo dei difetti del JavaScript: tutto a posto'
    }

    $temporaneo = Join-Path ([System.IO.Path]::GetTempPath()) 'emme-css-php.json'

    # Non si usa Out-File: in Windows PowerShell scrive un marcatore invisibile
    # all'inizio del file (il BOM) che JSON.parse rifiuta.
    $json = ( & $php @estensioni (Join-Path $PSScriptRoot 'genera-css-php.php') ) -join ''
    [System.IO.File]::WriteAllText( $temporaneo, $json, ( New-Object System.Text.UTF8Encoding $false ) )

    # --no-warnings: Node avvisa che css.js e' un modulo ES dentro un progetto
    # che non lo dichiara. Dichiararlo romperebbe la compilazione di webpack,
    # e l'avviso non significa niente per noi.
    & $node.Source --no-warnings (Join-Path $PSScriptRoot 'prove-confronto.mjs') $temporaneo
    if ( $LASTEXITCODE -ne 0 ) { $falliti++ }

    Remove-Item -Force $temporaneo -ErrorAction SilentlyContinue

    # Stesso confronto, sul calcolo del contrasto: il PHP produce i numeri, il
    # JavaScript li rifa' e si guarda se coincidono.
    $temporaneoContrasto = Join-Path ([System.IO.Path]::GetTempPath()) 'emme-contrasto-php.json'

    $jsonContrasto = ( & $php @estensioni (Join-Path $PSScriptRoot 'genera-contrasto-php.php') ) -join ''
    [System.IO.File]::WriteAllText( $temporaneoContrasto, $jsonContrasto, ( New-Object System.Text.UTF8Encoding $false ) )

    & $node.Source --no-warnings (Join-Path $PSScriptRoot 'prove-contrasto.mjs') $temporaneoContrasto
    if ( $LASTEXITCODE -ne 0 ) { $falliti++ }

    Remove-Item -Force $temporaneoContrasto -ErrorAction SilentlyContinue

    # IL BANCO DELL'EDITOR.
    #
    # Monta i nostri blocchi dentro all'editor vero di WordPress e guarda se
    # si disegnano e se le classi incontrano i selettori. Gli servono due
    # cose che su un altro computer possono non esserci - Chrome e un
    # WordPress su disco - e quando mancano lo DICE e si va avanti: una prova
    # che non si puo' fare non e' una prova fallita.
    $banco = Join-Path ( Split-Path $PSScriptRoot -Parent ) 'banco\banco.mjs'

    # Tre pagine. La prima e' la Home di un sito vero, cioe' un sito
    # vero con i suoi identificativi scritti a mano. La seconda e' piccola e
    # fatta apposta: tre fasce che si misurano, per il contenitore che ferma
    # il contenuto da solo. La terza seleziona dei blocchi e legge i loro
    # PANNELLI, che e' l'unico modo di sapere se un avviso arriva davvero
    # all'editor: un avviso che non compare non si vede.
    if ( Test-Path $banco ) {
        foreach ( $pagina in @( 'sottomarino-home.html', 'contenitore-che-ferma.html', 'contrasto-ereditato.html' ) ) {
            & $node.Source --no-warnings $banco --pagina $pagina
            $esitoBanco = $LASTEXITCODE

            # 2 vuol dire «non posso»: manca Chrome, manca WordPress, manca build.
            if ( $esitoBanco -eq 1 ) { $falliti++ }

            if ( $esitoBanco -eq 2 ) {
                $saltati++
                Write-Output "NON FATTO: il controllo dell editor su $pagina non si e potuto fare (vedi sopra)."
            }
        }
    }
    else {
        $saltati++
        Write-Output 'NON FATTO: manca banco\banco.mjs, il controllo dentro all editor non gira.'
    }

    # Le prove scritte in JavaScript che girano da sole, senza confronti con
    # il PHP: sono i pezzi che vivono solo nell'editor, dove il PHP non arriva.
    foreach ( $prova in Get-ChildItem -Path $PSScriptRoot -Filter 'prove-*.mjs' | Sort-Object Name ) {
        # Quelle che fanno il confronto si lanciano qui sopra, con il file
        # temporaneo come argomento: qui si saltano.
        if ( $prova.Name -in @( 'prove-confronto.mjs', 'prove-contrasto.mjs' ) ) { continue }

        & $node.Source --no-warnings $prova.FullName
        if ( $LASTEXITCODE -ne 0 ) { $falliti++ }
    }
}
else {
    $saltati++
    Write-Output 'NON FATTO: Node non trovato, saltati il confronto fra PHP e JavaScript, le prove in JavaScript e il controllo dentro all editor.'
}

if ( $falliti -gt 0 ) {
    Write-Output "$falliti file di prove con errori."
    exit 1
}

if ( $saltati -gt 0 ) {
    Write-Output ''
    Write-Output "Quello che si e potuto provare e passato, ma $saltati controlli NON sono stati fatti."
    Write-Output 'Un controllo che non gira conta zero fallite, cioe sembra verde: questo non e un verde.'
    exit 2
}

Write-Output 'Tutte le prove passate.'
exit 0
