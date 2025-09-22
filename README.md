# Leistungsverzeichnis

## Hintergrund

## Voraussetzung

- Eine laufende Wordpress Instanz oder als alternative ein Docker-Container mit einer Wordpress-Instanz.
- Die aktuelste Wordpress und PHP Version

## Einrichtung

## Dev-Modus
**⚠️ WARNUNG:** define( 'WP_ENVIRONMENT_TYPE', 'local' );
Achte darauf, dass der Dev-Modus nicht in der Produktion aktiviert ist. 

In der `wp-config.php` muss folgende Zeile hinzugefügt werden:

```php
define('LEISTUNGSVERZEICHNIS_DEV_MODE', true);
```

Mit dem Dev-Modus ist die Routen-Authentikation ausgeschaltet. Der Dev-Modus soll nur in der Entwicklung eingesetzt werden.

### Application Password für Entwicklungszwecke erstellen

In der `wp-config.php` muss die folgende Zeile hinzugefügt werden:

```php
define( 'WP_ENVIRONMENT_TYPE', 'local' );
```

Danach kann man ein Application Password im Profil erstellen.