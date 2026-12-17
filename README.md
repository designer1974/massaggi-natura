# Massaggi a Ravenna

Sito con prenotazioni, area cliente, tessera fedeltà e admin. PHP 8.1+ e SQLite, senza librerie esterne.

- `index.php` sito pubblico, `c.php` area cliente, `admin.php` admin, `api.php` richieste, `lib.php` regole comuni.
- `pagina.php` e `luoghi.php` pagine per Google (comuni e massaggi), `mappa.php` sitemap.
- Il database si crea da solo in `~/massaggi-dati/`, fuori dal sito pubblico e fuori da GitHub. Fai una copia di quella cartella per il backup.
- Password e cookie sono salvati solo come impronte. Nel repository non ci sono segreti.
- Testi, prezzi, orari, numero WhatsApp e premio si cambiano dall'admin.
- WhatsApp: il sito prepara il messaggio, una persona preme invio. L'invio automatico richiede WhatsApp Business Platform.

## Prova sul computer

    MASSAGGI_DATI=/tmp/dati php -S localhost:8000

## Crediti

Foto `img/sfondo.jpg`: "Window frame shadow on a curtain" di Steinar Engeland, CC0, Wikimedia Commons (modificata). Caratteri Rosarivo e Figtree, licenza OFL. Icone dei servizi da Simple Icons.
