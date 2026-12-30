# Ticket Board für osTicket

[![Validate](https://github.com/studio-prisma/osticket-plugin-board/actions/workflows/validate.yml/badge.svg)](https://github.com/studio-prisma/osticket-plugin-board/actions/workflows/validate.yml)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/License-GPL--2.0--or--later-blue.svg)](LICENSE)

Ein Board im Kanban-Stil für osTicket. Eine Spalte pro Ticketstatus, Unter-Tickets eingeklappt unter ihrem Eltern-Ticket. Agenten ziehen Karten, um den Status zu ändern. Kunden bekommen ein Board nur zum Lesen, mit genau den Tickets, die sie im Portal ohnehin sehen.

**[English version →](README.md)**

---

## Was es macht

| | Agenten-Panel | Kundenportal |
|---|---|---|
| Wo | Reiter „Board" vor „Aufgaben" und Applications → Board (`/scp/ajax.php/board`), und die Startseite des Panels: nach dem Login und über das Logo (Einstellung) | „Board" in der Portal-Navigation (`/ajax.php/board`) |
| Welche Tickets | Genau das, was Abteilungen, Zuweisungen und Weiterleitungen des Agenten erlauben (`Staff::getTicketsVisibility()`, wie in den Queues) | Eigene Tickets, Tickets der Organisation, wenn die Organisation sie teilt, und Mitwirkungen, wenn aktiviert (dieselben drei Quellen wie die Ticketliste im Portal) |
| Filter | Jede Queue und gespeicherte Suche des Agenten-Panels, über dem Board auswählbar, pro Agent gemerkt, über Sitzungen und Browser hinweg | Nein |
| Suche | Feld über dem Board, filtert die Karten beim Tippen: Ticketnummer, Aufgabennummer, Betreff, Name und Mail der anfragenden Person, Organisation, Abteilung, Zuweisung, Team, Unter-Tickets. `/` springt hinein, `Esc` leert es. Ohne Treffer oder wenn das Board am Kartenlimit abgeschnitten wurde, schickt ein Link dieselben Wörter an die Ticketsuche von osTicket | Dasselbe Feld, über Nummer, Betreff, Abteilung und Unter-Tickets |
| Team-Filter | Mehrere Teams auf einmal, dazu „Ohne Team“, zusätzlich zur gewählten Ansicht und unabhängig von der Gruppierung. Pro Agent gemerkt, über Sitzungen und Browser hinweg | Nein |
| Gespeicherte Ansichten | „Meine Ansichten“ in der Auswahl „Ansicht“: Queue, Team-Filter, Sortierung und Gruppierung unter einem Namen, im Board gespeichert und gelöscht. Jeder Agent sieht nur seine eigenen | Nein |
| Status ändern | Drag and Drop, oder `Alt+←` / `Alt+→` auf einer fokussierten Karte. Vor dem Schließen kommt eine Rückfrage | Nein |
| Schnellansicht | Klick oder `Enter` auf eine Karte: die Aufgaben des Tickets, die Ticket-Vorschau von osTicket, Übersicht, letzter Verlauf und Unter-Tickets auf einer Seite, plus die Aktionen, die die Rolle des Agenten erlaubt. Wer ein Ticket darin schließt, landet direkt bei der nächsten offenen Karte; in Abarbeitungs-Spalten wie einem Triage-Status geht es innerhalb der Spalte weiter (Einstellungen) | Nein |
| Aktionen | Ein Klick für Status, übernehmen, freigeben, als beantwortet markieren. Auswahllisten im Panel für Agent, Team, Abteilung und Priorität. Weiterleiten und Aufgabe anlegen öffnen die Dialoge von osTicket. Ein Statuswechsel lässt sich im Hinweis rückgängig machen | Nein |
| Interne Notiz | Aus der Schnellansicht, als Klartext. Text im Notizfeld wird mit der nächsten Aktion gespeichert, die du anklickst | Nein |
| Fälligkeit und Priorität | Markierungen für überfällig, heute fällig, morgen fällig sowie Priorität High/Emergency | Nein |
| Sortierung | Zuletzt geändert, Fälligkeit, Priorität, neueste, Nummer; pro Agent gemerkt | Nein |
| Gruppierung | Zeilen pro Organisation, zuständiger Person (oder Team) oder Abteilung, Spaltenköpfe mit Summen oben; pro Agent gemerkt | Nein |
| Spaltenlimits | Optional pro Status; eine Spalte über ihrem Limit wird markiert | Nein |
| Spaltenköpfe | Statusname oder ein Kürzel aus einer Eigenschaft der Statusliste (Einstellung), voller Name als Tooltip | Statusname |
| Live-Aktualisierung | Änderungen von anderswo erscheinen von selbst, solange du nichts tust, oder hinter einem Button „Aktualisierungen anzeigen", während du arbeitest | Nein |
| Pro Karte | Nummer, Betreff, Anfragende Person, Abteilung, Zuweisung, letzte Änderung, Überfällig-Markierung | Nummer, Betreff, Abteilung, letzte Änderung |
| Unter-Tickets | Eingeklappte Liste unter dem Eltern-Ticket, jeweils mit eigenem Status | Ebenso, beschränkt auf Unter-Tickets, die der Kunde sehen darf |
| Aufgaben | Markierung mit der Zahl offener Aufgaben auf der Karte. In der Schnellansicht: Nummer, Titel, Zuweisung, Fälligkeit (überfällig hervorgehoben) und Status, offene zuerst, abgeschlossene eingeklappt; die Nummer öffnet die Aufgabe | Nein, Aufgaben sind intern |
| AI Actions | Mit dem Plugin [AI Actions](https://github.com/studio-prisma/osticket-plugin-ai-actions) (ab 0.5.3): Sein Assistent kann „Zuweisung aufheben“ und „als beantwortet/unbeantwortet markieren“ über den Board-eigenen Handler planen, und Karten mit einem wartenden Vorschlag eines KI-Agenten bekommen einen Punkt | Nein |

**Die Filter sind die von osTicket, dazu ein Team-Filter und eine Suche.** Die Auswahl „Ansicht" listet die Queues und gespeicherten Suchen, die der Agent unter Tickets sieht, mit derselben Zugriffsprüfung (öffentliche Queues, eigene private Suchen, nie die eines anderen Agenten). Filter legt man an und speichert sie dort, wo man es gewohnt ist: Tickets, dann Suche, dann Speichern. Das Board übernimmt ihre Kriterien und dieselben Sichtbarkeitsregeln wie die Ticketliste. Unter-Tickets, die eine Queue als Zeilen ausblendet, erscheinen trotzdem eingeklappt unter dem Eltern-Ticket, beschränkt auf das, was der Agent sehen darf.

Der Team-Filter engt das, was die Ansicht zeigt, auf Tickets der gewählten Teams ein: Tickets, deren zugewiesenes Team dazugehört (die Spalte des Suchkriteriums „Assigned Team“ von osTicket), und Tickets, die einem Mitglied eines dieser Teams persönlich zugewiesen sind (Admin Panel, Agents, Teams, Members). Er engt nur ein; die Sichtbarkeit des Agenten gilt zuerst. Die Auswahl liegt pro Agent in der Config-Tabelle von osTicket (Namespace `studio-prisma.board.staff.<id>`), zusammen mit der letzten Ansicht, Sortierung und Gruppierung und den gespeicherten Ansichten. Eine gespeicherte Suche kann auch nach Team filtern, ersetzt aber die Queue und kann Sortierung und Gruppierung des Boards nicht speichern; der Team-Filter lässt sich mit jeder Ansicht kombinieren.

Spalten lassen sich verschieben, einklappen und ausblenden: am Spaltenkopf ziehen, über das Menü im Kopf oder in der Liste „Spalten“ in der Werkzeugleiste. Das Layout gehört zum Agenten, nicht zu einer gespeicherten Ansicht, und liegt bei den oben genannten Einstellungen. Administratoren können ihr Layout zum Standard für alle machen (Namespace `studio-prisma.board.default`); das eigene Layout eines Agenten geht vor. Ausblenden betrifft nur die Anzeige: Die Suche findet die Karten weiterhin und zeigt die Spalte dann.

Neben der Suche filtern „Überfällig“, „Heute“ und „Diese Woche“ die offenen Tickets nach Fälligkeit, jeweils mit Anzahl. Ein manuelles Fälligkeitsdatum geht vor dem SLA-Datum, wie in osTicket. „Diese Woche“ reicht von heute bis Sonntag, ohne Überfällige.

Die Suche verlässt den Browser nicht. Jede Karte trägt den Text, über den sie gefunden wird, serverseitig gerendert und escaped aus Feldern, die die betrachtende Person ohnehin sieht, und das Board blendet die Karten aus, die nicht jedes getippte Wort enthalten (Groß/klein und Akzente egal). Sie wirkt auf die geladenen Karten; Nachrichtentexte stehen nicht auf dem Board, dafür und für Tickets jenseits des Kartenlimits gibt der Link die Wörter an die Suche von osTicket weiter, die ihre eigenen Regeln anwendet.

**Die Aktionen laufen über den Code von osTicket.** Die Schnellansicht bietet nur an, was die Ticketansicht demselben Agenten anbieten würde. Status, übernehmen, freigeben, als beantwortet markieren, zuweisen, übergeben und Priorität laufen per Klick über `/board/act`. Der Endpunkt prüft dieselben Rollenrechte wie der Core-Dialog und ruft dann dieselben Core-Methoden mit denselben Formularen auf (`setStatus()`, `claim()`, `release()`, `markAnswered()`, `assign()`, `transfer()`, `updateField()`). Die Auswahllisten zeigen nur, was auch der Core-Dialog zeigen würde, alles andere lehnt der Endpunkt ab. Benachrichtigungen und Ticket-Historie kommen aus osTicket. Weiterleiten und Aufgabe anlegen öffnen weiter die Core-Dialoge. Notizen enden im `Ticket::postNote()` des Cores und werden als Klartext gespeichert.

**Aufgaben folgen doppelt den Regeln von osTicket.** Die Schnellansicht eines Tickets, das der Agent nicht sehen darf, antwortet wie bisher mit 404, also erscheint keine seiner Aufgaben. Bei einem sichtbaren Ticket wird eine Aufgabe nur gelistet und gezählt, wenn `Task::checkStaffPerm()` dem Agenten das Öffnen erlaubt (Abteilungszugriff, Zuweisung oder Team), jede gelistete Aufgabe öffnet sich also in `scp/tasks.php`. Der Reiter Aufgaben von osTicket listet alle Aufgaben eines sichtbaren Tickets; das Board zeigt die Teilmenge, die der Agent auch öffnen kann. Höchstens 50 pro Ticket, darüber verweist ein Hinweis auf den Reiter Aufgaben.

Unter-Tickets kommen aus `ost_ticket.ticket_pid`. In diese Spalte schreiben die Merge-Funktion von osTicket und die gängigen Unter-Ticket-Plugins. Thread-Einträge werden nie geladen, interne Notizen können also auf keinem der beiden Boards landen.

Keine Core-Datei wird verändert, keine Datei landet außerhalb des Plugin-Ordners. Das Plugin nutzt Hooks, die osTicket 1.18 mitbringt: `Application::registerStaffApp()` für den Menüeintrag, die Signale `ajax.scp` und `ajax.client` für seine Routen. Den Navigationseintrag im Portal und den Reiter „Board" im Agenten-Panel setzt ein Output-Buffer, weil keine der beiden Navigationen dafür einen Hook hat.

Warum `ajax.php` und nicht der `apps/`-Ordner von osTicket: In 1.18.4 ist keiner der beiden App-Dispatcher erreichbar. `apps/dispatcher.php` bricht mit einem Fatal Error ab (es lädt `client.inc.php` über einen Pfad, der aus `apps/` heraus nicht auflöst), und `scp/apps/dispatcher.php` verweigert direkte Aufrufe und erwartet eine `scp/apps.php`, die das Release nicht mitliefert.

---

## Voraussetzungen

- osTicket **1.18.x** (getestet: 1.18.4). Plugin-Instanzen, eingeführt mit 1.17, sind Pflicht.
- PHP **8.0 bis 8.4** (Syntaxprüfung auf allen fünf, der End-to-End-Lauf nutzt 8.3)
- Keine Änderung am Webserver. Das Board läuft über dieselben `ajax.php`-Pfade, die osTicket selbst schon aufruft. Was osTicket zum Laufen bringt (Apache, oder Nginx mit `PATH_INFO`), reicht.

---

## Installation

Vollständige Anleitung: **[docs/INSTALL.de.md](docs/INSTALL.de.md)** ([english](docs/INSTALL.md)).

Kurzfassung:

1. `board-<version>.zip` aus dem [letzten Release](https://github.com/studio-prisma/osticket-plugin-board/releases/latest) nach `include/plugins/` entpacken, sodass `include/plugins/board/plugin.php` entsteht.
2. Admin Panel → Manage → Plugins → Add New Plugin → **Ticket Board** → Install.
3. Plugin öffnen, Instanz anlegen, aktivieren. Agenten-Board an, Kunden-Board aus (Standard).
4. Smoke-Test aus INSTALL.de.md durchgehen. Erst danach das Kunden-Board einschalten.

---

## Konfiguration

| Einstellung | Standard | Zweck |
|---|---|---|
| Agent board | an | Eintrag unter Applications, Routen unter `/scp/ajax.php/board` |
| Agent navigation tab | an | Reiter „Board" in der oberen Navigation des Agenten-Panels, vor „Aufgaben". Der Eintrag unter Applications bleibt |
| Board as start page | an | Das Board ersetzt die Ticketliste als Startseite (`scp/index.php`): nach dem Login, über das Logo und über den Link „Agent Panel". Ein Login über einen Link (z. B. ein Ticket aus einer Benachrichtigung) öffnet weiter diesen Link; ein ausstehender Passwortwechsel oder 2FA-Schritt kommt zuerst. Der Tab „Tickets" öffnet weiter die Ticketliste |
| Client board | **aus** | Board nur zum Lesen im Portal. Aus heißt: die Route antwortet mit 404 |
| Client navigation link | an | „Board" in der Portal-Navigation. Aus: nur per URL erreichbar |
| Closed tickets, days | 14 | In der Standardansicht zeigen geschlossene Spalten Tickets, die in diesem Zeitraum geschlossen wurden. `0` blendet sie aus. Ist eine Queue oder Suche gewählt, entscheiden deren Kriterien |
| Column limits | leer | Statusname und Limit, z. B. `In Progress=5; Open=20`. Wird nur markiert, nichts wird blockiert |
| Status abbreviations | leer | Variablenname einer Eigenschaft der Liste Ticket Status (Admin-Panel → Verwalten → Listen → Ticket Status → Eigenschaften), z. B. `kuerzel`. Die Spaltenköpfe des Agenten-Boards zeigen den Wert dieser Eigenschaft, der volle Name bleibt Tooltip und das, was Screenreader vorlesen. Status ohne Wert behalten ihren Namen. Leer: aus. Das Kunden-Board zeigt immer die vollen Namen |
| Next ticket after closing | An | Nach dem Schließen aus der Schnellansicht öffnet das Panel die nächste offene Karte. Aus: Es bleibt beim geschlossenen Ticket |
| Next ticket after changing to | keine | Offene Status, die in der Schnellansicht gewählt ebenfalls zur nächsten offenen Karte springen, egal woher das Ticket kommt |
| Next ticket from these columns | keine | Abarbeitungs-Spalten, z. B. ein Triage-Status. Eine Aktion an einem Ticket darin öffnet die nächste Karte derselben Spalte; ist die Spalte leer, schließt sich die Schnellansicht. Hat Vorrang vor den beiden Einstellungen darüber |
| Actions that move on in these columns | Statuswechsel | Welche Aktionen in diesen Spalten zählen: Statuswechsel, zuweisen/übernehmen/freigeben, übergeben, Priorität, als beantwortet markieren |
| Live refresh, seconds | 60 | Wie oft das Agenten-Board auf Änderungen prüft. `0` schaltet es ab, sonst 15 bis 600 |
| Maximum cards per board | 300 | Tickets pro Seitenaufruf, neueste Aktivität zuerst (10 bis 2000) |

Farben und Radien sind CSS-Variablen auf `.spb-wrap`. Überschreiben im eigenen Stylesheet:

```css
.spb-wrap { --spb-accent: #330066; --spb-radius: 8px; }
```

Alle Variablen stehen oben in [assets/board.css](assets/board.css). Ein dunkles Theme setzt auch die Flächen: `--spb-drawer-bg`, `--spb-drawer-solid`, `--spb-card-bg`, `--spb-col-bg`, `--spb-fill`, und `--spb-accent-fill`, wenn der Akzent zu hell für weiße Schrift ist.

Das Board folgt den Systemeinstellungen für reduzierte Bewegung (die Schnellansicht blendet über, statt zu gleiten), reduzierte Transparenz (deckendes Panel) und erhöhten Kontrast.

---

## Tests

```bash
php tests/unit.php              # ohne osTicket
./dev/up.sh                     # lokales osTicket 1.18.4 in Docker, mit Testdaten
cd tests/e2e && npm ci && npx playwright test
./dev/down.sh
```

Die Unit-Tests decken Gruppierung, Verschachtelung, Escaping, den Navigationseintrag und die Grenzwerte der Konfiguration ab. Die End-to-End-Suite läuft gegen ein echtes osTicket mit drei Kunden in zwei Organisationen und zwei Agenten mit unterschiedlichen Rollen. Sie prüft, was jeder davon sieht, Drag and Drop, CSRF, abgelehnte Rechte, und dass Markup im Betreff Text bleibt. Details: [tests/README.md](tests/README.md).

Mail: Ein Statuswechsel vom Board läuft über dasselbe `Ticket::setStatus()` wie der Status-Dialog des Cores, ohne Kommentar. Im End-to-End-Lauf mit den Standard-Alarmeinstellungen von osTicket ging beim Schließen keine Mail an den Anfragenden (Mailpit, vorher 0, nachher 0). Maßgeblich sind deine Alarmeinstellungen; das Plugin verschickt selbst nichts.

Nicht geprüft: osTicket 1.17, Nginx, MySQL statt MariaDB, andere Portal-Themes als das Standard-Theme und ein eigenes Theme.

---

## Bekannte Grenzen

- **Eine Seite, kein Blättern.** Das Board zeigt höchstens „Maximum cards" Tickets, neueste Aktivität zuerst. Fehlen Tickets, erscheint ein Hinweis.
- **Die Suche durchsucht nur die geladenen Karten**, weder Nachrichtentexte noch Tickets jenseits des Kartenlimits; der Link zur Suche von osTicket deckt beides ab. Spaltenzahlen bleiben während der Suche Gesamtzahlen (Limits beziehen sich auf die echte Last); die Zeile neben dem Feld nennt die Treffer.
- **Gespeicherte Ansichten lassen sich nicht umbenennen oder teilen.** Speichern unter einem vorhandenen Namen ersetzt die Ansicht; bis zu 20 pro Agent.
- **Eine verschobene Karte bleibt bis zum Neuladen.** Fällt ein Ticket durch den Statuswechsel aus der gewählten Queue (etwa beim Schließen in „Open"), bleibt die Karte bis zum Neuladen in ihrer neuen Spalte.
- **Suchkriterien, die osTicket nicht unterstützt, werden ignoriert**, auf dem Board wie in der Ticketliste. Das ist das Verhalten von osTicket bei gespeicherten Suchen, kein Filter des Plugins.
- **Keine Antwort an Kunden aus dem Board.** Antworten bleiben in der Ticketansicht (die Schnellansicht verlinkt dorthin). Als überfällig markieren, zusammenführen, verknüpfen und das komplette Bearbeiten-Formular gibt es ebenfalls nicht, sie sind einen Klick entfernt in der Ticketansicht.
- **Direkte Aktionen haben kein Kommentarfeld wie der Core-Dialog.** Ein Statuswechsel aus der Schnellansicht trägt keinen eigenen Kommentar. Wer vorher ins Notizfeld schreibt, bekommt den Text als interne Notiz zum Wechsel. Die Antwort an Kunden bleibt in der Ticketansicht.
- **Nach einer Aktion bleibt die Schnellansicht beim Ticket**, nach dem Schließen mit „Next ticket after closing" dagegen springt sie zur nächsten offenen Karte in Board-Reihenfolge (weiter unten in der Spalte, dann die nächste offene Spalte). Ist keine offene Karte mehr übrig, schließt sich das Panel. Rückgängig setzt den vorigen Status wieder; eine mitgespeicherte Notiz bleibt stehen.
- **Notizen aus dem Board übergehen den Ticket-Lock.** Der Lock von osTicket schützt nur die Formulare der Ticketansicht vor doppeltem Absenden; die Notiz selbst läuft über dasselbe `Ticket::postNote()`.
- **Zeilen wechseln nicht die Zuständigkeit.** In der gruppierten Ansicht wandert eine Karte nur innerhalb ihrer Zeile zwischen den Status; in die Zeile einer anderen Organisation oder Person fallen lassen bewirkt nichts. Neu zuweisen geht über die Schnellansicht.
- **Fälligkeits-Markierungen zeigen, was Aufmerksamkeit braucht:** überfällig, heute, morgen. Ein Termin in einigen Tagen (oft nur die Standard-SLA) bekommt keine Markierung; „Sortierung: Fälligkeit" ordnet trotzdem danach.
- **Änderungen an Aufgaben lösen keine Live-Aktualisierung aus.** Eine anderswo angelegte oder abgeschlossene Aufgabe ändert die Markierung auf der Karte beim nächsten Laden des Boards; die Schnellansicht lädt immer frisch.
- **Die Live-Aktualisierung lädt das ganze Board im Hintergrund neu**, wenn sich etwas geändert hat, und pausiert in Hintergrund-Tabs. Bei vielen Agenten und kurzen Intervallen ist das ein zusätzlicher Seitenaufbau pro Agent und Änderung; 60 Sekunden sind nicht ohne Grund der Standard.
- **Ziehen ändert nur den Status.** Zuweisung, Priorität und der Rest laufen über die Schnellansicht. Die Reihenfolge der Karten innerhalb einer Spalte wird nicht gespeichert.
- **Kinder ziehen nicht mit.** Eine Eltern-Karte zu verschieben ändert nur das Eltern-Ticket. Unter-Tickets behalten ihren Status.
- **Deaktivierte Status** (Admin-Panel → Listen → Ticket Status → Deaktivieren) bekommen keine Spalte und stehen weder in der Schnellansicht noch in den Status-Auswahlen der Einstellungen, wie in osTickets eigenem Statusmenü. Solange noch Tickets darin stehen, bleibt ihre Spalte, markiert, damit sie nicht vom Board verschwinden: Karten lassen sich heraus-, aber nicht hineinschieben. Auch „Rückgängig" im Hinweis kann ein Ticket nicht in einen deaktivierten Status zurücksetzen.
- **Eine Ebene sichtbar.** Tiefere Hierarchien werden unter dem obersten sichtbaren Vorfahren zusammengefasst.
- **Der Navigationseintrag hängt am Portal-Markup.** Er kommt hinter den letzten Eintrag von `<ul id="nav">`. Ein Theme, das das Header-Template ohne diese Liste ersetzt, bekommt keinen Link. Das Board bleibt unter `/ajax.php/board` erreichbar.
- **Gast-Sitzungen** (Zugangslinks zu einem Ticket) bekommen kein Board. Sie sind an ein einzelnes Ticket gebunden.
- **Nicht für osTicket 2.0**, solange 2.0 das Plugin-Format ändert.

---

## Mitwirken

Siehe [CONTRIBUTING.md](CONTRIBUTING.md). Sicherheitslücken: siehe [SECURITY.md](SECURITY.md), nie als öffentliches Issue.

## Lizenz

[GPL-2.0-or-later](LICENSE) © studio-prisma. Das Plugin erweitert GPL-Klassen von osTicket und übernimmt deshalb dessen Lizenz.
