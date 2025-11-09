# Mautic Branding Bundle

Deze module voegt whitelabel/branding-mogelijkheden toe aan Mautic. Beheerders kunnen via de interface o.a. het login‑scherm en de admin‑omgeving personaliseren met eigen logo’s, kleuren en favicon, en een aangepaste footer‑tekst.

## Overzicht
- Plaats eigen logo’s (zijbalk en login‑pagina)
- Stel primaire merk‑kleuren in (knoppen, highlights)
- Pas zijbalk, submenu en top‑menu kleuren aan (achtergrond, links, hover, active)
- Bepaal login‑specifieke tekst- en linkkleuren (incl. knop-tekstkleur en hover)
- Upload een favicon
- Configureer bedrijfsnaam en footer‑tekst (prefix/suffix + extra regel)
- Alle wijzigingen worden als CSS geïnjecteerd, zonder thema‑bestanden te wijzigen

## Navigatie
- Ga naar: Admin > Algemeen > Mautic Branding (menu‑item met kwast‑icoon).
- Route: /branding (intern: `mautic_branding_index`).

## Bestandsopslag
- Configuratie wordt opgeslagen in: `media/branding/config.json`
- Uploads (logo’s en favicon) worden opgeslagen in: `media/branding/`
- Toegestane bestandsformaten: `png, jpg, jpeg, svg, ico`

## Functionaliteit en opties
Onderstaande velden/opties worden door de module ondersteund. Alle velden zijn optioneel; lege waarden laten het thema/de standaard ongemoeid.

1) Algemene identificatie/footer
- Bedrijfsnaam: `company_name`
- Footer prefix: `footer_prefix` (tekst vóór bedrijfsnaam)
- Footer suffix: `footer_suffix` (tekst ná bedrijfsnaam)
- Extra footer‑tekst (aparte regel): `footer_text`

2) Logo’s en afmetingen
- Zijbalk‑logo upload: `sidebar_logo_file` → URL: `sidebar_logo_url`
- Login‑logo upload: `login_logo_file` → URL: `login_logo_url`
- Favicon upload: `favicon_file` → URL: `favicon_url`
- Afmetingen/marges voor logo’s (optioneel, als CSS‑waarden, bijv. `120px`, `2rem`):
  - `sidebar_logo_width`, `sidebar_logo_height`
  - `sidebar_logo_margin_top`, `sidebar_logo_margin_bottom`
  - `login_logo_width`, `login_logo_height`
  - `login_logo_margin_top`, `login_logo_margin_bottom`

3) Primaire kleuren
- Primaire kleur: `primary_color` (bijv. knoppen/accents)
- Hover voor primaire kleur: `primary_hover`

4) Zijbalk & submenu (linker navigatie)
- Achtergrond zijbalk‑logo: `sidebar_logo_bg`
- Achtergrond zijbalk: `sidebar_bg`
- Achtergrond submenu: `submenu_bg`
- Hover achtergrond submenu: `submenu_hover_bg`
- Linkkleuren binnen submenu (overrulen zijbalk‑links):
  - `submenu_link_color`
  - `submenu_link_hover`
  - `submenu_link_active`
- Divider/strepen: `divider_color`
- Submenu bullet/indicator:
  - Achtergrond: `submenu_bullet_bg`
  - Schaduw: `submenu_bullet_shadow`
- Leverancier/label links (tekst): `provider_left`

5) Algemene links (buiten submenu)
- Link tekstkleur: `link_text_color`
- Link hover kleur: `link_hover_color`
- Link active kleur: `link_active_color`

6) Top‑menu (dropdowns in bovenbalk)
- Achtergrond: `topmenu_bg`
- Hover achtergrond: `topmenu_hover_bg`
- Link tekst: `topmenu_link_color`
- Link hover: `topmenu_link_hover`
- Link active: `topmenu_link_active`
- Notificatie‑tekstkleur: `topmenu_notification_text`

7) Login‑pagina (specifieke overrides)
- Tekstkleur: `login_text_color`
- Linkkleur: `login_link_color`
- Link hover kleur: `login_link_hover_color`
- Knop‑tekstkleur: `login_button_text_color`
- Knop‑tekstkleur (hover/focus): `login_button_text_hover_color`

Opmerking: login‑specifieke kleuren worden met extra zekerheid (runtime CSS/JS) toegepast zodat ze winnen van thema‑CSS.

## Werking (technisch)
- De instellingen worden geladen uit `media/branding/config.json`.
- Een Event Subscriber injecteert de benodigde CSS in de app (Symfony event: `CoreEvents::VIEW_INJECT_CUSTOM_ASSETS`).
- Voor de login‑pagina worden, indien nodig, extra CSS‑regels en enkele CSS‑variabelen (op `body`) gezet, zodat tekst- en linkkleuren consistent worden overschreven.
- Uploads worden verplaatst naar `media/branding/` met bestandsnamen in de vorm `<type>_YYYYMMDD_HHMMSS.<ext>`.

## Reset naar standaard
- In de interface is een “Reset” beschikbaar. Deze verwijdert `media/branding/config.json`. 
- Na reset gelden weer de standaard Mautic‑stijlen en ‑assets (tenzij er logo’s zijn geüpload; verwijder die indien nodig handmatig uit `media/branding/`).

## Beperkingen en tips
- Zorg dat `media/branding/` bestaat en schrijfbaar is voor de webserver.
- Alleen de genoemde extensies worden geaccepteerd. SVG’s worden als bestand gelinkt (niet gesanitized); gebruik alleen vertrouwde bronnen.
- Laat velden leeg om thema‑standaard te behouden; ingevulde waarden overschrijven de standaard.
- Primaire kleuren die exact gelijk zijn aan de standaard kunnen door de module intern leeggemaakt worden om dubbele styling te voorkomen.

## Compatibiliteit
- Gemaakt voor Mautic 5‑omgevingen (Symfony‑gebaseerd). Andere versies werken mogelijk, maar zijn niet expliciet getest.

## Probleemoplossing
- “Map niet schrijfbaar” melding: controleer de permissies op `media/branding/`.
- “Upload mislukt of bestandstype niet toegestaan”: controleer de bestandsextensie en max. uploadlimieten in PHP/webserver.
- Veranderingen niet zichtbaar? Leeg de Mautic cache en ververs de pagina hard (Ctrl/Cmd + F5). Bij login‑kleuren kan een ad‑blocker/extra CSS invloed hebben.
