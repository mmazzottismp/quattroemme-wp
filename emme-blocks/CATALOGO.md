# Catalogo dei blocchi quattroemme

> Questo file e' **prodotto**: si rigenera con `npm run catalogo`. Non si
> modifica a mano, perche' la prossima generazione cancella tutto.

E' il documento scritto **per una macchina**: nomi registrati, attributi con
tipo e valore predefinito, e la marcatura cosi' come finisce dentro al
contenuto del post. Il documento per le persone e' `MANUALE.md`.

## Le tre regole che non si indovinano

1. **Tutti i blocchi sono dinamici.** Nel contenuto del post finisce solo il
   commento con gli attributi: il markup lo compone `render.php` quando la
   pagina viene servita. Non si scrive HTML dentro ai nostri blocchi.
2. **L'aspetto sta tutto in `emmeStyle`**, un attributo che ogni blocco ha.
   E' un oggetto con dentro i gruppi elencati piu' sotto. Non esistono altri
   attributi di aspetto.
3. **Un blocco figlio non sa il suo posto.** Chi annida dichiara `parent` o
   `ancestor`: quei blocchi si inseriscono solo dentro al loro genitore.

## I blocchi

23 blocchi. Il nome registrato e' quello che va scritto nella marcatura.

### `emme/button`

**quattroemme Button** — A button with the icon next to the text, or the icon alone. Shape, colours and spacing come from the theme and change with the chosen style; the quattroemme panels are there for the exceptions.

- Annida altri blocchi: **no**
- Legge dal contesto: `emme/modulo`
- Parole chiave: 4m, button, cta, icon, anchor, link, action

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `testo` | string | `""` |
| `url` | string | `""` |
| `apriNuovaScheda` | boolean | `false` |
| `nofollow` | boolean | `false` |
| `icona` | string | `""` |
| `posizioneIcona` | string | `"prima"` |
| `dimensioneIcona` | string | `""` |
| `allineamento` | string | `""` |

Marcatura minima:

```html
<!-- wp:emme/button /-->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/button {"testo":"Il testo che si legge","url":"https://esempio.it/pagina","apriNuovaScheda":false,"nofollow":false,"icona":"arrow-right","posizioneIcona":"prima"} /-->
```

Fuori dall'esempio perche' accettano una lista chiusa di valori che il `block.json` non dichiara ancora: `dimensioneIcona`, `allineamento`. Senza, prendono il loro predefinito.

### `emme/campo`

**quattroemme Form field** — One question inside a quattroemme form: a line of text, an email address, a phone number, a long message, a list to pick from, tick boxes, or the consent tick. It only works inside a form.

- Annida altri blocchi: **no**
- Deve avere fra i suoi antenati: `emme/modulo`
- Legge dal contesto: `emme/modulo`
- Parole chiave: 4m, field, input, form, contact, question

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `tipo` | string | `"testo"` |
| `nome` | string | `""` |
| `etichetta` | string | `""` |
| `descrizione` | string | `""` |
| `segnaposto` | string | `""` |
| `obbligatorio` | boolean | `false` |
| `opzioni` | string | `""` |
| `autocompletamento` | string | `""` |
| `righe` | number | `6` |

Marcatura minima:

```html
<!-- wp:emme/campo /-->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/campo {"tipo":"testo","nome":"nome-campo","etichetta":"Nome e cognome","descrizione":"Una riga di spiegazione","segnaposto":"Scrivi qui","obbligatorio":false,"opzioni":["Prima scelta","Seconda scelta"],"righe":6} /-->
```

Fuori dall'esempio perche' accettano una lista chiusa di valori che il `block.json` non dichiara ancora: `autocompletamento`. Senza, prendono il loro predefinito.

### `emme/carosello`

**quattroemme Carousel in depth** — Slides in a row through space: the one in the centre is straight and in front, the others step back and turn towards the centre. You turn it by clicking a slide AT THE SIDE, by dragging, with the arrows or with the keyboard; the one in the centre does not react to clicks because that is where the content lives. Every slide is a quattroemme container, so it has all of its panels. Without JavaScript it stays a readable stack.

- Annida altri blocchi: **si**
- Parole chiave: 4m, slideshow, carousel, slider, slides, 3d, coverflow

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `larghezza` | number | `60` |
| `passo` | number | `62` |
| `profondita` | number | `180` |
| `giro` | number | `25` |
| `visibili` | number | `2` |
| `durata` | number | `500` |
| `intervallo` | number | `5000` |
| `adatta` | boolean | `false` |
| `anello` | boolean | `true` |
| `automatico` | boolean | `false` |
| `etichetta` | string | `""` |

Marcatura minima:

```html
<!-- wp:emme/carosello -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/carosello -->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/carosello {"larghezza":60,"passo":62,"profondita":180,"giro":25,"visibili":2,"durata":500,"intervallo":5000,"adatta":false,"anello":true,"automatico":false,"etichetta":"Nome e cognome"} -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/carosello -->
```

### `emme/container`

**quattroemme Container** — Section, row or column. It arranges what it holds stacked, in a row or on a twelve column grid, with different spacing for desktop, tablet and phone. It nests.

- Annida altri blocchi: **si**
- Legge dal contesto: `postId`, `postType`
- Parole chiave: 4m, section, row, column, grid, container

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `tagName` | string | `"div"` |
| `href` | string | `""` |
| `apriNuovaScheda` | boolean | `false` |
| `nofollow` | boolean | `false` |
| `collegaArticolo` | boolean | `false` |

Marcatura minima:

```html
<!-- wp:emme/container -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/container -->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/container {"tagName":"div","apriNuovaScheda":false,"nofollow":false,"collegaArticolo":false} -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/container -->
```

Fuori dall'esempio perche' accettano una lista chiusa di valori che il `block.json` non dichiara ancora: `href`. Senza, prendono il loro predefinito.

### `emme/contatore`

**quattroemme Counter** — A number that counts up when it comes into view. The final figure is written in the page, so without JavaScript the right number is there anyway, standing still.

- Annida altri blocchi: **no**
- Parole chiave: 4m, counter, number, statistics, count

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `da` | number | `0` |
| `a` | number | `100` |
| `durata` | number | `1200` |
| `decimali` | number | `0` |
| `prima` | string | `""` |
| `dopo` | string | `""` |

Marcatura minima:

```html
<!-- wp:emme/contatore /-->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/contatore {"da":0,"a":100,"durata":1200,"decimali":0,"prima":"Prezzo: ","dopo":" euro"} /-->
```

### `emme/dato-campo`

**quattroemme Custom field** — A custom field of the article being drawn, read by its name: the dates of a course, a place, a price. It reads the field straight from WordPress, so it works whether the field was filled in by hand or by a custom-field plugin, and it depends on none of them.

- Annida altri blocchi: **no**
- Legge dal contesto: `postId`, `postType`
- Parole chiave: 4m, post, meta, custom field, loop

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `chiave` | string | `""` |
| `prima` | string | `""` |
| `dopo` | string | `""` |
| `inRiga` | boolean | `false` |

Marcatura minima:

```html
<!-- wp:emme/dato-campo /-->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/dato-campo {"chiave":"prezzo","prima":"Prezzo: ","dopo":" euro","inRiga":false} /-->
```

### `emme/dato-data`

**quattroemme Post date** — The date of the article being drawn. It follows the format set in the site settings, so changing it there changes it everywhere, and it can show the last change instead of the publication.

- Annida altri blocchi: **no**
- Legge dal contesto: `postId`, `postType`
- Parole chiave: 4m, post, date, loop, archive

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `formato` | string | `""` |
| `quale` | string | `"pubblicazione"` |
| `collegato` | boolean | `false` |

Marcatura minima:

```html
<!-- wp:emme/dato-data /-->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/dato-data {"formato":"j F Y","quale":"pubblicazione","collegato":false} /-->
```

### `emme/dato-immagine`

**quattroemme Post image** — The featured image of the article being drawn. WordPress hands over the right copy for each screen, so a phone downloads the small file and a desktop the large one. Crop and forced ratio come from the Dimensions panel, like any other image.

- Annida altri blocchi: **no**
- Legge dal contesto: `postId`, `postType`
- Parole chiave: 4m, post, image, featured, loop, archive

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `misura` | string | `"large"` |
| `collegato` | boolean | `true` |
| `priorita` | boolean | `false` |

Marcatura minima:

```html
<!-- wp:emme/dato-immagine /-->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/dato-immagine {"misura":"large","collegato":true,"priorita":false} /-->
```

### `emme/dato-riassunto`

**quattroemme Post excerpt** — A few lines of the article being drawn: the summary written by hand if there is one, otherwise the beginning of the text, cut at a whole word. You choose how many words and what the link after it says.

- Annida altri blocchi: **no**
- Legge dal contesto: `postId`, `postType`
- Parole chiave: 4m, post, excerpt, summary, loop, archive

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `parole` | number | `25` |
| `oltre` | string | `""` |

Marcatura minima:

```html
<!-- wp:emme/dato-riassunto /-->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/dato-riassunto {"parole":25} /-->
```

Fuori dall'esempio perche' accettano una lista chiusa di valori che il `block.json` non dichiara ancora: `oltre`. Senza, prendono il loro predefinito.

### `emme/dato-termini`

**quattroemme Post terms** — The categories, the tags, or any other grouping of the article being drawn. It is the little pill you see on a card. The pill look comes from the Background, Inner space and Border panels, like on any other block.

- Annida altri blocchi: **no**
- Legge dal contesto: `postId`, `postType`
- Parole chiave: 4m, post, terms, category, tag, taxonomy, loop

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `tassonomia` | string | `"category"` |
| `separatore` | string | `", "` |
| `quanti` | number | `0` |
| `collegati` | boolean | `false` |

Marcatura minima:

```html
<!-- wp:emme/dato-termini /-->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/dato-termini {"tassonomia":"category","separatore":", ","quanti":0,"collegati":false} /-->
```

### `emme/dato-titolo`

**quattroemme Title taken from the post** — You cannot type into this one: the text is the title of the article being drawn, and it changes on its own. Inside a list it changes at every turn; in the single post template it is the article being read. To change the words, edit the article. It carries the six looks the theme declares, like any quattroemme heading.

- Annida altri blocchi: **no**
- Legge dal contesto: `postId`, `postType`
- Parole chiave: 4m, post, title, loop, archive, automatic

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `aspetto` | string | `"sezione"` |
| `livello` | string | `"h3"` |
| `peso` | string | `""` |
| `allineamento` | string | `""` |
| `collegato` | boolean | `true` |

Marcatura minima:

```html
<!-- wp:emme/dato-titolo /-->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/dato-titolo {"aspetto":"sezione","livello":"h3","collegato":true} /-->
```

Fuori dall'esempio perche' accettano una lista chiusa di valori che il `block.json` non dichiara ancora: `peso`, `allineamento`. Senza, prendono il loro predefinito.

### `emme/elenco`

**quattroemme List** — Goes and fetches the articles of the site and repeats one card for each. You draw the card once, inside; it fills it with a different article every time. In an archive template it takes what to fetch from the address being opened.

- Annida altri blocchi: **si**
- Parole chiave: 4m, list, loop, query, posts, archive, news

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `eredita` | boolean | `false` |
| `tipo` | string | `"post"` |
| `quanti` | number | `6` |
| `salta` | number | `0` |
| `ordine` | string | `"recenti"` |
| `tassonomia` | string | `""` |
| `termini` | array | `[]` |
| `escludiCorrente` | boolean | `true` |
| `paginazione` | string | `"niente"` |
| `scalare` | number | `0` |
| `niente` | string | `""` |

Marcatura minima:

```html
<!-- wp:emme/elenco -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/elenco -->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/elenco {"eredita":false,"tipo":"post","quanti":6,"salta":0,"ordine":"recenti","tassonomia":"category","termini":[],"escludiCorrente":true,"paginazione":"niente","scalare":0} -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/elenco -->
```

Fuori dall'esempio perche' accettano una lista chiusa di valori che il `block.json` non dichiara ancora: `niente`. Senza, prendono il loro predefinito.

### `emme/fisarmonica`

**quattroemme Accordion** — Questions that open and close. It is built on the browser's own disclosure element, so it works with no JavaScript at all and the keyboard handles it by itself. The group decides the look of all the rows and whether only one can stay open.

- Annida altri blocchi: **si**
- Da' al contesto: `emme/fisarmonica`, `emme/fisarmonicaUno`, `emme/fisarmonicaSegno`
- Parole chiave: 4m, accordion, faq, toggle, collapse, questions

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `uno` | boolean | `true` |
| `segno` | string | `"piu"` |
| `segnoASinistra` | boolean | `false` |
| `tempo` | number | `250` |

Marcatura minima:

```html
<!-- wp:emme/fisarmonica -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/fisarmonica -->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/fisarmonica {"uno":true,"segno":"piu","segnoASinistra":false,"tempo":250} -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/fisarmonica -->
```

### `emme/fisarmonica-voce`

**Accordion row** — One question and its answer. Inside it goes anything: text, images, a form. It only works inside a quattroemme Accordion.

- Annida altri blocchi: **si**
- Si inserisce solo dentro a: `emme/fisarmonica`
- Legge dal contesto: `emme/fisarmonica`, `emme/fisarmonicaUno`, `emme/fisarmonicaSegno`
- Parole chiave: 4m, accordion, row, question, answer

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `titolo` | string | `""` |
| `aperta` | boolean | `false` |

Marcatura minima:

```html
<!-- wp:emme/fisarmonica-voce -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/fisarmonica-voce -->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/fisarmonica-voce {"titolo":"Il titolo della scheda","aperta":false} -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/fisarmonica-voce -->
```

### `emme/flip`

**quattroemme Two sided card** — A card that turns and shows its back. The heading on the front, the explanation or the button behind. The two faces are two quattroemme containers, so they have all of their panels: background, spacing, border, even the animated background.

- Annida altri blocchi: **si**
- Parole chiave: 4m, reveal, card, turn, flip, back, 3d

| Attributo | Tipo | Predefinito |
|---|---|---|
| `durata` | number | `700` |
| `effetto` | string | `"giro"` |
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `etichetta` | string | `""` |
| `innesco` | string | `"mouse"` |
| `verso` | string | `"destra"` |

Marcatura minima:

```html
<!-- wp:emme/flip -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/flip -->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/flip {"durata":700,"effetto":"giro","etichetta":"Nome e cognome","innesco":"mouse","verso":"destra"} -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/flip -->
```

### `emme/heading`

**quattroemme Heading** — A heading where the look and the level are two separate choices. The look comes from six shapes the theme declares, so they stay the same across the whole site; the level is the structure of the document, and it follows what the page needs, not how big the text should be.

- Annida altri blocchi: **no**
- Parole chiave: 4m, heading, title, headline, eyebrow, subtitle

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `testo` | string | `""` |
| `aspetto` | string | `"sezione"` |
| `livello` | string | `"h2"` |
| `peso` | string | `""` |
| `corsivo` | boolean | `false` |
| `sottolineato` | boolean | `false` |
| `allineamento` | string | `""` |

Marcatura minima:

```html
<!-- wp:emme/heading /-->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/heading {"testo":"Il testo che si legge","aspetto":"sezione","livello":"h2","corsivo":false,"sottolineato":false} /-->
```

Fuori dall'esempio perche' accettano una lista chiusa di valori che il `block.json` non dichiara ancora: `peso`, `allineamento`. Senza, prendono il loro predefinito.

### `emme/icon`

**quattroemme Icon** — An icon drawn inside the page, from the quattroemme library. It takes the colour of the text around it and can be closed inside a coloured circle with the Background, Inner space and Border panels.

- Annida altri blocchi: **no**
- Parole chiave: 4m, icon, symbol, svg, pictogram

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `icona` | string | `""` |
| `dimensione` | string | `""` |
| `spessore` | string | `""` |
| `descrizione` | string | `""` |
| `allineamento` | string | `""` |

Marcatura minima:

```html
<!-- wp:emme/icon /-->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/icon {"icona":"arrow-right","descrizione":"Una riga di spiegazione"} /-->
```

Fuori dall'esempio perche' accettano una lista chiusa di valori che il `block.json` non dichiara ancora: `dimensione`, `spessore`, `allineamento`. Senza, prendono il loro predefinito.

### `emme/image`

**quattroemme Image** — An image with borders, corners, shadow, a forced ratio and cropping. It takes the right sizes from WordPress, so a phone downloads the small file and a desktop the large one.

- Annida altri blocchi: **no**
- Parole chiave: 4m, image, photo, figure, media, crop

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `id` | number | `0` |
| `url` | string | `""` |
| `alt` | string | `""` |
| `decorativa` | boolean | `false` |
| `dimensione` | string | `"large"` |
| `allineamento` | string | `""` |
| `href` | string | `""` |
| `apriNuovaScheda` | boolean | `false` |
| `nofollow` | boolean | `false` |
| `priorita` | boolean | `false` |
| `didascalia` | string | `""` |
| `lightbox` | boolean | `false` |
| `gruppoLightbox` | string | `""` |

Marcatura minima:

```html
<!-- wp:emme/image /-->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/image {"id":0,"url":"https://esempio.it/pagina","alt":"Che cosa si vede nella fotografia","decorativa":false,"dimensione":"large","apriNuovaScheda":false,"nofollow":false,"priorita":false,"didascalia":"La didascalia sotto la fotografia","lightbox":false} /-->
```

Fuori dall'esempio perche' accettano una lista chiusa di valori che il `block.json` non dichiara ancora: `allineamento`, `href`, `gruppoLightbox`. Senza, prendono il loro predefinito.

### `emme/mazzo`

**quattroemme Deck** — One card that opens into many. At rest the cards sit in a pile, each one peeking out from under the first; on hover or on click they fly out around it, like cards thrown on a table. Where each one lands is worked out when the page is written, and the flight is pure CSS: no JavaScript at all.

- Annida altri blocchi: **si**
- Da' al contesto: `emme/mazzo`
- Parole chiave: 4m, deck, cards, fan, explode, scatter, pile

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `apertura` | string | `"passaggio"` |
| `disposizione` | string | `"cerchio"` |
| `distanza` | number | `240` |
| `girate` | string | `"storte"` |
| `angolo` | number | `12` |
| `angoloPerno` | number | `0` |
| `tempo` | number | `600` |
| `curva` | string | `"cubic-bezier(0.34, 1.3, 0.64, 1)"` |

Marcatura minima:

```html
<!-- wp:emme/mazzo -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/mazzo -->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/mazzo {"apertura":"passaggio","disposizione":"cerchio","distanza":240,"girate":"storte","angolo":12,"angoloPerno":0,"tempo":600,"curva":"cubic-bezier(0.34, 1.3, 0.64, 1)"} -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/mazzo -->
```

### `emme/mazzo-carta`

**Card** — One card of the deck. Inside it goes anything: a title, a picture, a line of text. The first card is the centre one, the one that stays put and opens the deck. It only works inside quattroemme Deck.

- Annida altri blocchi: **si**
- Si inserisce solo dentro a: `emme/mazzo`
- Legge dal contesto: `emme/mazzo`
- Parole chiave: 4m, card, deck

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |

Marcatura minima:

```html
<!-- wp:emme/mazzo-carta -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/mazzo-carta -->
```

### `emme/modulo`

**quattroemme Contact form** — A form made of blocks: the fields are added, removed and moved like any other block, and they can be laid out in columns with a quattroemme container. Messages are saved in the site and sent by email. It works without JavaScript and calls no outside server.

- Annida altri blocchi: **si**
- Da' al contesto: `emme/modulo`
- Parole chiave: 4m, form, contact, email, message, enquiry

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `destinatario` | string | `""` |
| `oggetto` | string | `""` |
| `messaggioOk` | string | `""` |
| `ricevuta` | string | `""` |
| `salva` | boolean | `true` |
| `conservazione` | number | `0` |
| `bloccaInvio` | boolean | `true` |

Marcatura minima:

```html
<!-- wp:emme/modulo -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/modulo -->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/modulo {"salva":true,"conservazione":0,"bloccaInvio":true} -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/modulo -->
```

Fuori dall'esempio perche' accettano una lista chiusa di valori che il `block.json` non dichiara ancora: `destinatario`, `oggetto`, `messaggioOk`, `ricevuta`. Senza, prendono il loro predefinito.

### `emme/schede`

**quattroemme Tabs** — Content split into tabs, one visible at a time. It is built on the browser's own radio group, so it works with no JavaScript at all and the arrow keys move between tabs by themselves. The group decides the look of all the tabs.

- Annida altri blocchi: **si**
- Da' al contesto: `emme/schede`, `emme/schedeAspetto`
- Parole chiave: 4m, tabs, tab, panels, switch

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `aspetto` | string | `"linguette"` |
| `allineamento` | string | `"sinistra"` |

Marcatura minima:

```html
<!-- wp:emme/schede -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/schede -->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/schede {"aspetto":"linguette","allineamento":"sinistra"} -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/schede -->
```

### `emme/schede-voce`

**Tab** — One tab and the panel behind it. Inside it goes anything: text, images, a form. It only works inside quattroemme Tabs.

- Annida altri blocchi: **si**
- Si inserisce solo dentro a: `emme/schede`
- Legge dal contesto: `emme/schede`, `emme/schedeAspetto`
- Parole chiave: 4m, tab, panel

| Attributo | Tipo | Predefinito |
|---|---|---|
| `emmeId` | string | `""` |
| `emmeStyle` | object | `{}` |
| `titolo` | string | `""` |

Marcatura minima:

```html
<!-- wp:emme/schede-voce -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/schede-voce -->
```

Marcatura di esempio, da incollare cosi' com'e':

```html
<!-- wp:emme/schede-voce {"titolo":"Il titolo della scheda"} -->
	<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->
<!-- /wp:emme/schede-voce -->
```

## `emmeStyle`: il vocabolario dell'aspetto

Ogni blocco ha l'attributo `emmeStyle`. E' un oggetto diviso in gruppi, e
ogni gruppo ha le sue proprieta'. La fonte e' `shared/emme-style.schema.json`,
che e' un JSON Schema vero: niente di quello che non e' dichiarato li' viene
letto da nessuno.

Le proprieta' che accettano uno schermo (`desktop`, `tablet`, `mobile`) si
scrivono come oggetto: `{"top": {"desktop": "2rem", "mobile": "1rem"}}`.

### `emmeStyle.layout`

### `emmeStyle.spacing`

### `emmeStyle.size`

### `emmeStyle.typography`

### `emmeStyle.background`

### `emmeStyle.filters`

### `emmeStyle.border`

### `emmeStyle.hover`

### `emmeStyle.visibility`

### `emmeStyle.position`

### `emmeStyle.scroll`

### `emmeStyle.animation`

### `emmeStyle.fields`

### `emmeStyle.accordion`

## Il contratto dei nomi

I nomi dei blocchi e dei loro attributi sono congelati dal 2026-11-09
(e dal 2026-12-10 per quelli nati dopo): sono scritti dentro al
database dei siti gia' consegnati, e cambiarne uno non rompe il codice — rompe
le pagine. Quello che si impara da questo catalogo vale anche fra un anno.

Congelati oggi: **23 blocchi**, 
**166 attributi**.

