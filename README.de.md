# moonshine-order-files

[English](README.md) | **Deutsch** | [Русский](README.ru.md)

Dateien an Bestellungen für den MoonShine-Shop (`schilinskialexander/moonshine-shop`), MoonShine v5 / Laravel 13.

Fertige Dateien werden im Admin an die Bestellung gehängt, der Kunde lädt sie über einen geschützten Link herunter.

![moonshine-order-files: Bildschirmfoto 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-order-files/main/docs/images/order-files.png)

## Funktionen

- Bereich „Dateien zur Bestellung“ in der Bestellansicht im Admin (Hochladen, Löschen, Download-Zähler)
- Dateien liegen auf einer nicht öffentlichen Disk (Standard `local`, Ordner `order-files`)
- Download unter `/download/{bestellschlüssel}/{datei}`, nur mit dem geheimen Bestellschlüssel, gedrosselt
- Optional: Download erst nach Zahlungseingang, maximale Anzahl Downloads, Ablauf nach X Tagen
- Download-Links in der Mail „Bestellung abgeschlossen“ (Design fertig)
- Liste der Dateien auf der Bestellseite und im Kundenkonto

Die Anbindung an den Shop läuft über dessen Erweiterungspunkte `OrderAdminExtension`, `MailSectionProvider` und `order_view_partials`. Am Bestell-Model steht die Relation `designFiles()` zur Verfügung.

## Korrekturabzug

Für Bestellungen, bei denen eine Position das Kennzeichen `proof_required` trägt (z. B. Aufpreis-Option „mit Korrekturabzug“ aus `moonshine-product-options`).

1. Beim Bestellen entsteht Version 1 „In Vorbereitung“ (Listener auf `OrderPlaced`).
2. Admin, Bestellansicht → „Korrekturabzug“: PDF, PNG, JPG oder SVG hochladen (mehrere möglich, Art am Inhalt erkannt) oder „Aus Gestaltung erzeugen“, optional mit Nachricht, und senden. Der Kunde erhält eine Mail mit Link.
3. Der Kunde öffnet `korrektur/{bestellschlüssel}` im Shop der Bestellung, gibt frei (mit Bestätigung) oder beschreibt Änderungen. Der Betreiber erhält eine Mail (`proofs.notify_address`, sonst `moonshine-shop.mail.admin_address`).
4. Nach einem Änderungswunsch sendet der Admin eine neue Version. „Freigegeben“ ist endgültig.

Jeder Schritt steht als Notiz in der Bestellung. Bestellbestätigung und Kundenkonto zeigen den Stand mit Link. Admin, Verkauf → „Korrekturabzüge“ listet die aktuelle Version je Bestellung mit Statusfilter. Der Menüeintrag zeigt die Zahl der Abzüge, bei denen der Betreiber handeln muss.

Dateien liegen auf der privaten Disk (`proofs.directory`, Standard `order-proofs`) und werden nur mit dem Bestellschlüssel (Kunde) oder der MoonShine-Anmeldung (Admin) ausgeliefert, mit `nosniff` und Sandbox-CSP.

Weitere Quellen für „Aus Gestaltung erzeugen“ registrieren `Contracts\ProofGenerator` mit dem Tag `ProofGenerator::TAG`; `moonshine-product-designer` tut das automatisch.

## Installation

```bash
composer require schilinskialexander/moonshine-order-files
php artisan migrate
```

Der ServiceProvider wird automatisch erkannt (Package Discovery).

### Konfiguration

```bash
php artisan vendor:publish --tag=moonshine-order-files-config
php artisan vendor:publish --tag=moonshine-order-files-lang
```

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `disk` | `local` (`ORDER_FILES_DISK`) | Speicherort, nicht öffentlich |
| `directory` | `order-files` | Ordner auf der Disk |
| `require_paid` | `true` | Download erst nach Zahlungseingang |
| `max_downloads` | `null` | Maximale Downloads je Datei |
| `expires_after_days` | `null` | Gültigkeit ab Hochladen in Tagen |
| `allowed_extensions` | zip, png, psd, … | Erlaubte Dateiendungen |
| `max_size_kb` | `204800` | Maximale Dateigröße (auch `upload_max_filesize` in PHP beachten) |
| `proofs.directory` | `order-proofs` | Ordner der Korrekturabzüge |
| `proofs.max_size_kb` | `20480` | Maximale Größe je Abzugsdatei |
| `proofs.notify_address` | `null` (`ORDER_PROOFS_NOTIFY_EMAIL`) | Empfänger der Kundenantworten, leer = Shop-Adresse |

## Entwicklung

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Downloads nur im Kundenkonto

`'account_only' => true`: Download nur angemeldet und nur für das Kundenkonto der Bestellung (sonst Anmeldung, danach weiter zum Download). Die Mail „Deine Bestellung ist fertig“ und die Bestellseite ohne Anmeldung verlinken statt der Dateien die Bestellung im Konto (`OrderFile::accountUrl()`).

## Verwandte Pakete

| Paket | Zweck | Beziehung |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.de.md) | Shop: Katalog, Warenkorb, Kasse, Bestellungen, Kundenkonto | erforderlich |
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable/blob/main/README.de.md) | Übersetzbare Felder, Slugs und Sprachpräfixe | erforderlich |
| [moonshine-product-designer](https://github.com/SchilinskiAlexander/moonshine-product-designer/blob/main/README.de.md) | Produktdesigner mit Vorlagen und Logo-Upload | optionale Anbindung |

Alle Pakete sind für MoonShine 5: [Übersicht auf Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Unterstützen

Wenn dir dieses Paket Zeit spart, kannst du dich über [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander) bedanken. Ich spare auf einen Segelkatamaran. ⛵

## Lizenz

MIT, siehe [LICENSE](LICENSE).
