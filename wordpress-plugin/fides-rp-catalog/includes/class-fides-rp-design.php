<?php
/**
 * Design-system integration for relying parties (design pilot).
 *
 * Data, labels, filters and links for the pilot overview and detail page.
 * A relying party page says what a service asks for or accepts, as far as the
 * record states it. Every value comes from the record; a field that is absent
 * is left out of the page. The labels mirror assets/rp-catalog.js (listing) so
 * both views show the same facts for the same record.
 *
 * @package fides-rp-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/trait-fides-rp-cx.php';

final class Fides_RP_Design {

    use Fides_RP_CX;

    public const STYLE_HANDLE  = 'fides-rp-design';
    public const SCRIPT_HANDLE = 'fides-rp-design';
    public const PAGE_SIZE     = 30;
    public const PAGE_PARAM    = 'catalog_page';

    private const MONTHS    = array('Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec');
    private const MONTHS_NL = array('jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec');

    /**
     * Dutch patterns for interface text built from numbers, names or dates. TranslatePress cannot match such strings
     * (one text node per record or count), so they are translated here when the page language is not English. Fixed
     * text without variables stays in the TranslatePress dictionary (learn/nl-translations.php).
     */
    private const NL = array(
        '%d relying party'                                     => '%d vertrouwende partij',
        '%d relying parties'                                   => '%d vertrouwende partijen',
        '%d of %d relying parties'                             => '%d van %d vertrouwende partijen',
        'Accepts %d credential'                                => 'Accepteert %d credential',
        'Accepts %d credentials'                               => 'Accepteert %d credentials',
        'Updated %s'                                           => 'Bijgewerkt %s',
        'Page %d of %d'                                        => 'Pagina %d van %d',
        'Page %d'                                              => 'Pagina %d',
        '%d selected'                                          => '%d geselecteerd',
        'Remove %s'                                            => '%s verwijderen',
        ' active'                                              => ' actief',
        'Selection'                                            => 'Selectie',
        'Readiness'                                            => 'Gereedheid',
        'Interaction'                                          => 'Interactie',
        'Country'                                              => 'Land',
        'Credential format'                                    => 'Credentialformaat',
        'Accepted credential'                                  => 'Geaccepteerd credential',
        'Supported wallet'                                     => 'Ondersteunde wallet',
        'Technical demo'                                       => 'Technische demo',
        'Use case demo'                                        => 'Usecasedemo',
        'Production pilot'                                     => 'Productiepilot',
        'Production'                                           => 'Productie',
        'Proximity and remote'                                 => 'Proximity en remote',
        'Overview'                                             => 'Overzicht',
        'Accepted credentials'                                 => 'Geaccepteerde credentials',
        'Features'                                             => 'Functies',
        'Use cases'                                            => 'Usecases',
        'Supported wallets'                                    => 'Ondersteunde wallets',
        'Technical details'                                    => 'Technische gegevens',
        'Operational status'                                   => 'Operationele status',
        'Live'                                                 => 'Live',
        'Beta'                                                 => 'Beta',
        'Development'                                          => 'In ontwikkeling',
        'Deprecated'                                           => 'Uitgefaseerd',
        'No relying parties match %s with the selected filters.' => 'Geen vertrouwende partijen komen overeen met %s en de gekozen filters.',
        'No relying parties match %s.'                         => 'Geen vertrouwende partijen komen overeen met %s.',
        'No relying parties match the selected filters.'       => 'Geen vertrouwende partijen komen overeen met de gekozen filters.',
        'Sector'                                               => 'Sector',
        'All sectors'                                          => 'Alle sectoren',
        'Theme of accepted credentials'                        => 'Thema van geaccepteerde credentials',
        'All themes'                                           => 'Alle thema’s',
        'Sector filter: relying parties that list the sector %s themselves.' => 'Sectorfilter: vertrouwende partijen die zelf de sector %s vermelden.',
        'Theme filter: relying parties that accept at least one credential type in the theme %s.' => 'Themafilter: vertrouwende partijen die minstens één credentialtype in het thema %s accepteren.',
        'Public sector'                                        => 'Publieke sector',
        'Finance'                                              => 'Financiën',
        'Trade'                                                => 'Handel',
        'Supply chain'                                         => 'Toeleveringsketen',
        'Manufacturing'                                        => 'Industrie',
        'Energy'                                               => 'Energie',
        'Agriculture'                                          => 'Landbouw',
        'Food'                                                 => 'Voeding',
        'Retail'                                               => 'Retail',
        'Healthcare'                                           => 'Gezondheidszorg',
        'Education'                                            => 'Onderwijs',
        'Construction'                                         => 'Bouw',
        'Mobility'                                             => 'Mobiliteit',
        'Digital'                                              => 'Digitaal',
        'Identity & Access'                                    => 'Identiteit en toegang',
        'Business & Mandates'                                  => 'Bedrijven en mandaten',
        'Payments & Commerce'                                  => 'Betalen en handel',
        'Work & Qualifications'                                => 'Werk en kwalificaties',
        'Products, Trade & Supply Chains'                      => 'Producten, handel en toeleveringsketens',
        'Government & Compliance'                              => 'Overheid en naleving',
        'Visit website'                                        => 'Website bezoeken',
        'Documentation'                                        => 'Documentatie',
        'Edit'                                                 => 'Bewerken',
        'Edit this listing'                                    => 'Deze vermelding bewerken',
        'Share'                                                => 'Delen',
        'Share this relying party'                             => 'Deel deze vertrouwende partij',
        'Share on LinkedIn'                                    => 'Delen via LinkedIn',
        'Copy link'                                            => 'Link kopiëren',
        'Link copied'                                          => 'Link gekopieerd',
        'Service overview'                                     => 'Dienstoverzicht',
        'Interaction mode'                                     => 'Interactiemodus',
        'Accepted credential types'                            => 'Geaccepteerde credentialtypen',
        'What does Community Listing mean?'                    => 'Wat betekent een communityvermelding?',
        'What does Official Listing mean?'                     => 'Wat betekent een officiële vermelding?',
        'Definition of readiness'                              => 'Definitie van gereedheid',
        'Definition of interaction mode'                       => 'Definitie van interactiemodus',
        'Definition of status'                                 => 'Definitie van status',
        'Definition of VC format'                              => 'Definitie van VC-formaat',
        'Definition of presentation protocol'                  => 'Definitie van presentatieprotocol',
        'Definition of interop profile'                        => 'Definitie van interoperabiliteitsprofiel',
        'Definition of sectors'                                => 'Definitie van sectoren',
        'Definition of country'                                => 'Definitie van land',
        'Definition of languages'                              => 'Definitie van talen',
        'Definition of features'                               => 'Definitie van functies',
        'Official Listing'                                     => 'Officiële vermelding',
        'Community Listing'                                    => 'Communityvermelding',
        'The provider manages this listing and keeps it up to date.' => 'De aanbieder beheert deze vermelding en houdt hem bij.',
        'The FIDES community contributed this listing from public sources. The provider has not claimed it yet, so some details may be missing or out of date.' => 'De FIDES-community heeft deze vermelding aangeleverd op basis van openbare bronnen. De aanbieder heeft hem nog niet geclaimd, dus sommige gegevens kunnen ontbreken of verouderd zijn.',
        'On this page'                                         => 'Op deze pagina',
        'Back'                                                 => 'Terug',
        'Back to results'                                      => 'Terug naar resultaten',
        'Relying Parties'                                      => 'Vertrouwende partijen',
        'Ecosystem Explorer'                                   => 'Ecosystem Explorer',
        'Learn more'                                           => 'Meer uitleg',
        'Credentials'                                          => 'Credentials',
        'Wallets'                                              => 'Wallets',
        'Issuers'                                              => 'Uitgevers',
        'Specifications'                                       => 'Specificaties',
        'No description provided yet.'                         => 'Nog geen beschrijving.',
        'No use cases linked yet.'                             => 'Nog geen usecases gekoppeld.',
        'No accepted credential types listed yet.'             => 'Nog geen geaccepteerde credentialtypen.',
        'No supported wallets listed yet.'                     => 'Nog geen ondersteunde wallets.',
        'No issuers share a catalog-linked credential type with this relying party.' => 'Geen uitgever deelt een gekoppeld credentialtype met deze vertrouwende partij.',
        'Wallets listed as working with this relying party. A missing catalog link is not evidence that a wallet is unsupported.' => 'Wallets die volgens de vermelding met deze vertrouwende partij werken. Een ontbrekende cataloguslink bewijst niet dat een wallet niet wordt ondersteund.',
        'These issuers offer credential types that this relying party accepts. This does not establish a direct integration.' => 'Deze uitgevers bieden credentialtypen die deze vertrouwende partij accepteert. Dat is geen bewijs van een directe integratie.',
        'Show more'                                            => 'Meer tonen',
        'Show less'                                            => 'Minder tonen',
        'View all'                                             => 'Alles tonen',
        'View less'                                            => 'Minder tonen',
        'Last updated'                                         => 'Laatst bijgewerkt',
        'Not provided'                                         => 'Niet opgegeven',
        'No videos or images provided yet.'                    => 'Nog geen video’s of afbeeldingen.',
        'Media'                                                => 'Media',
        'Formats and protocols'                                => 'Formaten en protocollen',
        'Service details'                                      => 'Dienstdetails',
        'VC format'                                            => 'VC-formaat',
        'Presentation protocol'                                => 'Presentatieprotocol',
        'Interop profile'                                      => 'Interoperabiliteitsprofiel',
        'Sectors'                                              => 'Sectoren',
        'Languages'                                            => 'Talen',
        'Open documentation'                                   => 'Documentatie openen',
        'Test credentials'                                     => 'Testcredentials',
        'Open test credentials'                                => 'Testcredentials openen',
        'API endpoint'                                         => 'API-endpoint',
        'Open API endpoint'                                    => 'API-endpoint openen',
        'No catalog reference'                                 => 'Geen catalogusverwijzing',
        '(opens in a new tab)'                                 => '(opent in een nieuw tabblad)',
        'Sign in to like'                                      => 'Log in om te liken',
        'Like this relying party'                              => 'Like deze vertrouwende partij',
        'Your like could not be saved. Please try again.'      => 'Je like kon niet worden opgeslagen. Probeer het opnieuw.',
        'like'                                                 => 'like',
        'likes'                                                => 'likes',
        'Ask FIDES'                                            => 'Vraag het FIDES',
        'What is %s and which credentials does it accept?'     => 'Wat is %s en welke credentials accepteert het?',
        'Ask anything about relying parties…'                  => 'Vraag iets over vertrouwende partijen…',
        ' about this relying party'                            => ' over deze vertrouwende partij',
        ' about relying parties'                               => ' over vertrouwende partijen',
        ' a relying party'                                     => ' een vertrouwende partij',
        'Add'                                                  => 'Toevoegen',
        'Update'                                               => 'Bijwerken',
        'Add  a relying party'                                 => 'Een vertrouwende partij toevoegen',
        'Update  a relying party'                              => 'Een vertrouwende partij bijwerken',
        'Filters'                                              => 'Filters',
        'Clear'                                                => 'Wissen',
        'Clear filters'                                        => 'Filters wissen',
        'Close filters'                                        => 'Filters sluiten',
        'Clear all'                                            => 'Alles wissen',
        'Show'                                                 => 'Toon',
        'result'                                               => 'resultaat',
        'results'                                              => 'resultaten',
        'Apply filters'                                        => 'Filters toepassen',
        'Search'                                               => 'Zoeken',
        'Search relying parties'                               => 'Zoek vertrouwende partijen',
        'Sort by:'                                             => 'Sorteer op:',
        'Sort by'                                              => 'Sorteer op',
        'Close sort options'                                   => 'Sorteeropties sluiten',
        'View'                                                 => 'Weergave',
        'Card view'                                            => 'Kaartweergave',
        'List view'                                            => 'Lijstweergave',
        'or'                                                   => 'of',
        'Active filters'                                       => 'Actieve filters',
        '(remove filter)'                                      => '(filter verwijderen)',
        'Relying parties'                                      => 'Vertrouwende partijen',
        'relying party'                                        => 'vertrouwende partij',
        'relying parties'                                      => 'vertrouwende partijen',
        'Countries'                                            => 'Landen',
        'New last 30 days'                                     => 'Nieuw in de laatste 30 dagen',
        'Name'                                                 => 'Naam',
        'Organization'                                         => 'Organisatie',
        'Showing'                                              => 'Getoond',
        'of'                                                   => 'van',
        'Previous'                                             => 'Vorige',
        'Next'                                                 => 'Volgende',
        'Catalog pages'                                        => 'Cataloguspagina’s',
        'No relying parties match your search and filters.'    => 'Geen vertrouwende partijen komen overeen met je zoekopdracht en filters.',
        'Try another search term or remove a filter.'          => 'Probeer een andere zoekterm of verwijder een filter.',
        'Clear search and filters'                             => 'Zoeken en filters wissen',
        'Quick filters'                                        => 'Snelfilters',
        'Explain filter: %s'                                   => 'Uitleg bij filter: %s',
        'How far the relying party service has progressed, from a technical demo to production.' => 'Hoe ver de dienst van de vertrouwende partij is, van een technische demo tot productie.',
        'Credential types this relying party accepts, when they are linked to the credential catalog.' => 'Credentialtypen die deze vertrouwende partij accepteert, wanneer ze aan de credentialcatalogus zijn gekoppeld.',
        'The relying party catalog could not be loaded right now.' => 'De catalogus van vertrouwende partijen kan nu niet worden geladen.',
        'Please try again in a few minutes. The catalog data is also available on' => 'Probeer het over een paar minuten opnieuw. De catalogusgegevens staan ook op',
        'Explore applications and services that request and verify digital credentials.' => 'Bekijk toepassingen en diensten die digitale credentials opvragen en controleren.',
        'Use this catalog to compare relying parties, the credentials they accept, and the wallets they work with.' => 'Gebruik deze catalogus om vertrouwende partijen, de credentials die ze accepteren en de wallets waarmee ze werken te vergelijken.',
        'Browse applications and services that request and verify digital credentials.' => 'Blader door toepassingen en diensten die digitale credentials opvragen en controleren.',
        'Add or update a listing'                              => 'Een vermelding toevoegen of bijwerken',
        'Help keep the catalog up to date. Submit a listing or suggest an update.' => 'Help de catalogus actueel te houden. Dien een vermelding in of stel een wijziging voor.',
        'Organizations catalog'                                => 'Organisatiecatalogus',
        'Linked relying parties'                               => 'Gekoppelde vertrouwende partijen',
        'Filters applied.'                                     => 'Filters toegepast.',
        'This relying party is not in the current FIDES catalog.' => 'Deze vertrouwende partij staat niet in de huidige FIDES-catalogus.',
        'Relying party'                                        => 'Vertrouwende partij',
        'All relying parties'                                  => 'Alle vertrouwende partijen',
        'Likes'                                                => 'Likes',
        'A-Z'                                                  => 'A-Z',
        'Added last 30 days'                                   => 'Toegevoegd in de laatste 30 dagen',
        'Includes video'                                       => 'Met video',
        'Official listings only'                               => 'Alleen officiële vermeldingen',
        'Ecosystem'                                            => 'Ecosysteem',
        'Theme'                                                => 'Thema',
        'Proximity'                                            => 'Proximity',
        'Remote'                                               => 'Remote',
        'Both'                                                 => 'Beide',
        'Protocols & credentials'                              => 'Protocollen en credentials',
        'Links & documentation'                                => 'Links en documentatie',
        'View current listing'                                 => 'Huidige vermelding bekijken',
        'Find a relying party'                                 => 'Zoek een vertrouwende partij',
        'Find the relying party you want to update. You can review its current catalog information before submitting your proposal.' => 'Zoek de vertrouwende partij die je wilt bijwerken. Je kunt de huidige catalogusgegevens bekijken voordat je je voorstel indient.',
        'Find relying party *'                                 => 'Zoek vertrouwende partij *',
        'Start typing…'                                        => 'Begin met typen…',
        'Search results'                                       => 'Zoekresultaten',
        'Editing'                                              => 'Bewerken',
        'Choose different'                                     => 'Kies een andere',
        'Relying party name *'                                 => 'Naam van de vertrouwende partij *',
        'RP id *'                                              => 'ID van de vertrouwende partij *',
        'Readiness *'                                          => 'Gereedheid *',
        'Country *'                                            => 'Land *',
        'Interaction mode *'                                   => 'Interactiemodus *',
        'Description'                                          => 'Beschrijving',
        'Logo URL'                                             => 'Logo-URL',
        'Website'                                              => 'Website',
        'Cover images'                                         => 'Omslagafbeeldingen',
        'Demo videos'                                          => 'Demovideo’s',
        'Presentation protocols'                               => 'Presentatieprotocollen',
        'Interop profiles'                                     => 'Interoperabiliteitsprofielen',
        'Fields marked * are required.'                        => 'Velden met * zijn verplicht.',
        'I confirm this information may be published *'        => 'Ik bevestig dat deze informatie gepubliceerd mag worden *',
        'Cancel'                                               => 'Annuleren',
        'Submit update proposal'                               => 'Wijzigingsvoorstel indienen',
        'Submit relying party'                                 => 'Vertrouwende partij indienen',
        'Organization *'                                       => 'Organisatie *',
        'Organization:'                                        => 'Organisatie:',
        'Start typing organization name…'                      => 'Begin met het typen van de organisatienaam…',
        'Contact email *'                                      => 'Contact-e-mailadres *',
        'Taken from your FIDES account; used for submission review only.' => 'Afkomstig van je FIDES-account; alleen gebruikt voor de beoordeling van de inzending.',
        'Your WordPress profile must have a valid email address before you can submit.' => 'Je WordPress-profiel moet een geldig e-mailadres hebben voordat je kunt indienen.',
        'Adding and updating a relying party works on a larger screen (tablet in landscape, laptop or desktop). Open this page on a wider screen to continue.' => 'Een vertrouwende partij toevoegen of bijwerken kan op een groter scherm (tablet liggend, laptop of desktop). Open deze pagina op een breder scherm om verder te gaan.',
        'Remove image'                                         => 'Afbeelding verwijderen',
        'Remove video'                                         => 'Video verwijderen',
        'Remove'                                               => 'Verwijderen',
        'Upload'                                               => 'Uploaden',
        'Uploading…'                                           => 'Uploaden…',
        'Image uploaded.'                                      => 'Afbeelding geüpload.',
        'Image upload failed.'                                 => 'Uploaden van de afbeelding is mislukt.',
        'Image upload failed due to a network error.'          => 'Uploaden van de afbeelding is mislukt door een netwerkfout.',
        'Upload succeeded but no URL was returned.'            => 'Uploaden is gelukt, maar er is geen URL teruggegeven.',
        'Missing API configuration.'                           => 'API-configuratie ontbreekt.',
        'Search by name…'                                      => 'Zoek op naam…',
        'Select'                                               => 'Selecteren',
        'Unnamed'                                              => 'Naamloos',
        'Select an organization.'                              => 'Selecteer een organisatie.',
        'Name is required.'                                    => 'Naam is verplicht.',
        'Select a readiness level.'                            => 'Selecteer een gereedheidsniveau.',
        'Select a country.'                                    => 'Selecteer een land.',
        'Select an interaction mode.'                          => 'Selecteer een interactiemodus.',
        'Invalid relying party id.'                            => 'Ongeldige ID van de vertrouwende partij.',
        'Loading relying party details…'                       => 'Gegevens van de vertrouwende partij laden…',
        'Stable catalog id (lowercase, hyphens). Used in the detail address /relying-party/{id}/. Older links that use ?rp= still open the same record.' => 'Vaste catalogus-ID (kleine letters, koppeltekens). Staat in het detailadres /relying-party/{id}/. Oudere links met ?rp= openen hetzelfde record.',
        'Search for your relying party, then review and edit the fields below.' => 'Zoek je vertrouwende partij en controleer daarna de velden hieronder.',
        'Select the organization, then enter the relying party details for the FIDES RP Catalog.' => 'Selecteer de organisatie en vul daarna de gegevens van de vertrouwende partij voor de FIDES-catalogus in.',
        'Update relying party'                                 => 'Vertrouwende partij bijwerken',
        'Add a relying party'                                  => 'Vertrouwende partij toevoegen',
        'Update a relying party'                               => 'Een vertrouwende partij bijwerken',
        'Back to Relying Parties'                              => 'Terug naar vertrouwende partijen',
        'You must be signed in to submit relying party catalog changes.' => 'Je moet ingelogd zijn om wijzigingen in de catalogus van vertrouwende partijen in te dienen.',
        'You need a FIDES Community account to submit a relying party.' => 'Je hebt een FIDES Community-account nodig om een vertrouwende partij in te dienen.',
        'You need a FIDES Community account to suggest a relying party update.' => 'Je hebt een FIDES Community-account nodig om een wijziging van een vertrouwende partij voor te stellen.',
        'Sign in to continue'                                  => 'Log in om verder te gaan',
        'Propose changes to an existing catalog listing. Every change is reviewed before publication.' => 'Stel wijzigingen voor op een bestaande catalogusvermelding. Elke wijziging wordt beoordeeld voordat hij wordt gepubliceerd.',
        'Submit a new relying party for review before it appears in the catalog.' => 'Dien een nieuwe vertrouwende partij in ter beoordeling voordat hij in de catalogus verschijnt.',
        'This relying party belongs to a Pro organization. Only the linked owner or a site administrator can suggest updates.' => 'Deze vertrouwende partij hoort bij een Pro-organisatie. Alleen de gekoppelde eigenaar of een sitebeheerder kan wijzigingen voorstellen.',
        'Relying party submissions are unavailable (missing submission core or adapter).' => 'Indienen van vertrouwende partijen is niet beschikbaar (de indienmodule of adapter ontbreekt).',
        'Brief description of the verifier and its use case.'  => 'Korte beschrijving van de verifier en de usecase.',
        'Maximum %s characters in the published catalog description.' => 'Maximaal %s tekens in de gepubliceerde catalogusbeschrijving.',
        '%s / %s characters'                                   => '%s / %s tekens',
        'Breadcrumb'                                           => 'Kruimelpad',
        'Enter a valid RP id.'                                 => 'Vul een geldige ID van de vertrouwende partij in.',
        'Could not load relying party details.'                => 'De gegevens van de vertrouwende partij konden niet worden geladen.',
        'Could not load relying party details due to a network error.' => 'De gegevens van de vertrouwende partij konden niet worden geladen door een netwerkfout.',
        'Your WordPress profile must have a valid email address before submitting.' => 'Je WordPress-profiel moet een geldig e-mailadres hebben voordat je indient.',
        'Description must be at most %s characters.'           => 'De beschrijving mag maximaal %s tekens zijn.',
        'Invalid submission target.'                           => 'Ongeldig indiendoel.',
        'Submitting…'                                          => 'Indienen…',
        'Submission failed.'                                   => 'Indienen is mislukt.',
        'Submission failed due to a network error.'            => 'Indienen is mislukt door een netwerkfout.',
    );

    /** True when the page is shown in another language than English (TranslatePress switches the locale on /nl/). */
    public static function is_dutch(): bool {
        foreach (array(function_exists('determine_locale') ? (string) determine_locale() : '', (string) get_locale()) as $locale) {
            if ($locale !== '' && stripos($locale, 'nl') === 0) {
                return true;
            }
        }
        return false;
    }

    /** Interface text with optional sprintf arguments; Dutch when the page is Dutch and a pattern exists. */
    public static function t(string $english, ...$args): string {
        $pattern = (self::is_dutch() && isset(self::NL[ $english ])) ? self::NL[ $english ] : $english;
        return $args ? vsprintf($pattern, $args) : $pattern;
    }

    /** "1 relying party" / "102 relying parties": singular and plural are separate patterns. */
    public static function n(int $count, string $singular, string $plural): string {
        return self::t($count === 1 ? $singular : $plural, $count);
    }

    /** The shared use-case row prints "Updated <date>" as one text node; on a Dutch page the date and the word follow the page language. */
    public static function localize_card_html(string $html): string {
        if (! self::is_dutch()) {
            return $html;
        }
        return (string) preg_replace_callback('/Updated (\d{1,2}) (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec) (\d{4})/', static function (array $m): string {
            $index = array_search($m[2], self::MONTHS, true);
            return 'Bijgewerkt ' . $m[1] . ' ' . self::MONTHS_NL[ (int) $index ] . ' ' . $m[3];
        }, $html);
    }

    /** Attribute that keeps TranslatePress away from text that is already in the page language. */
    public static function no_translation_attr(): string {
        return self::is_dutch() ? ' data-no-translation' : '';
    }

    /** READINESS_LABELS in the listing script. */
    private const READINESS_LABELS = array(
        'technical-demo'   => 'Technical demo',
        'use-case-demo'    => 'Use case demo',
        'production-pilot' => 'Production pilot',
        'production'       => 'Production',
    );

    /** Readiness order of the filter, least to most mature, as the listing shows it. */
    private const READINESS_ORDER = array('production', 'production-pilot', 'use-case-demo', 'technical-demo');

    /** INTERACTION_MODE_LABELS in the listing script (schema: proximity | remote | both). */
    private const INTERACTION_LABELS = array('proximity' => 'Proximity', 'remote' => 'Remote', 'both' => 'Proximity and remote');
    private const INTERACTION_ORDER  = array('proximity', 'remote', 'both');

    /** CREDENTIAL_FORMAT_DISPLAY in the listing script. */
    private const FORMAT_LABELS = array(
        'sd_jwt_vc'          => 'SD-JWT VC',
        'mdoc'               => 'ISO mDoc',
        'jwt_vc'             => 'JWT VC',
        'vcdm_1_1'           => 'VCDM 1.1',
        'vcdm_2_0'           => 'VCDM 2.0',
        'anoncreds'          => 'AnonCreds',
        'idemix'             => 'Idemix',
        'apple_wallet_pass'  => 'Apple Wallet Pass',
        'google_wallet_pass' => 'Google Wallet Pass',
        'acdc'               => 'ACDC',
    );

    /** SECTOR_LABELS in the listing script. */
    private const SECTOR_LABELS = array(
        'public_sector' => 'Public sector', 'finance' => 'Finance', 'trade' => 'Trade', 'supply_chain' => 'Supply chain',
        'manufacturing' => 'Manufacturing', 'energy' => 'Energy', 'agriculture' => 'Agriculture', 'food' => 'Food',
        'retail' => 'Retail', 'healthcare' => 'Healthcare', 'education' => 'Education', 'construction' => 'Construction',
        'mobility' => 'Mobility', 'digital' => 'Digital',
    );

    private const LANGUAGE_NAMES = array('en' => 'English', 'nl' => 'Dutch', 'de' => 'German', 'fr' => 'French', 'es' => 'Spanish', 'it' => 'Italian', 'fi' => 'Finnish', 'sv' => 'Swedish');

    private const COUNTRY_NAMES = array(
        'CZ' => 'Czech Republic',
        'EU' => 'European Union',
        'KR' => 'South Korea',
        'XK' => 'Kosovo',
        'TR' => 'Turkey',
        'VA' => 'Vatican City',
        'US' => 'United States',
        'GB' => 'United Kingdom',
    );

    /** Filter groups of the overview: URL parameter => label (popover title) and "all" label. */
    public const FILTERS = array(
        'readiness'   => array('Readiness', 'All readiness levels'),
        'interaction' => array('Interaction', 'All interaction modes'),
        'country'     => array('Country', 'All countries'),
        'sector'      => array('Sector', 'All sectors'),
        'theme'       => array('Theme of accepted credentials', 'All themes'),
        'format'      => array('Credential format', 'All formats'),
        'credential'  => array('Accepted credential', 'All credential types'),
        'wallet'      => array('Supported wallet', 'All wallets'),
    );

    /** @var list<array<string, mixed>>|null */
    private static ?array $items = null;

    /** @var array<string, list<array<string, mixed>>>|null relying party id => linked use cases */
    private static ?array $use_cases = null;

    private static ?string $pilot_detail_base = null;
    private static ?string $pilot_overview_base = null;

    public static function bootstrap(): void {
        self::bootstrap_cx();
    }

    /** Drop per-request caches (tests switch fixtures between calls). */
    public static function flush_cache(): void {
        self::$items               = null;
        self::$use_cases           = null;
        self::$pilot_detail_base   = null;
        self::$pilot_overview_base = null;
        self::$likes               = array();
        self::$detail_page_id      = null;
        self::$listing_url         = null;
        self::$vocabulary          = null;
        self::$issuer_items        = null;
        self::$credential_index    = null;
    }

    // ---------- Data ----------

    /**
     * Published relying parties: the shared catalog cache, else the bundled export.
     *
     * @return list<array<string, mixed>>
     */
    public static function items(): array {
        if (self::$items !== null) {
            return self::$items;
        }
        $items = array();
        if (class_exists('Fides_Catalog_Source')) {
            $source = Fides_Catalog_Source::for('rp');
            if ($source) {
                $items = $source->all();
            }
        }
        if (empty($items)) {
            $path  = FIDES_RP_CATALOG_PLUGIN_DIR . 'data/aggregated.json';
            $data  = file_exists($path) ? json_decode((string) file_get_contents($path), true) : null;
            $items = is_array($data) && isset($data['relyingParties']) && is_array($data['relyingParties']) ? $data['relyingParties'] : array();
        }
        /** Filters the relying parties used by the design views. */
        $items       = apply_filters('fides_rp_design_items', $items);
        self::$items = array_values(array_filter(is_array($items) ? $items : array(), static function ($item) {
            return is_array($item) && ! empty($item['id']) && ! empty($item['name']);
        }));
        return self::$items;
    }

    /** @return array<string, mixed>|null */
    public static function find(string $id): ?array {
        $id = trim(rawurldecode($id));
        if ($id === '') {
            return null;
        }
        foreach (self::items() as $item) {
            if ((string) $item['id'] === $id) {
                return $item;
            }
        }
        return null;
    }

    /** Pilot overview permalink when a pilot page contains [fides_rp_catalog design="pilot"]; '' otherwise. */
    public static function pilot_overview_base(): string {
        if (self::$pilot_overview_base !== null) {
            return self::$pilot_overview_base;
        }
        self::$pilot_overview_base = '';
        $posts = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'posts_per_page'   => 20,
            'meta_key'         => '_fides_design_pilot',
            'meta_value'       => '1',
            'suppress_filters' => true,
        ));
        foreach ($posts as $post) {
            if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'fides_rp_catalog')) {
                self::$pilot_overview_base = (string) get_permalink($post);
                break;
            }
        }
        return self::$pilot_overview_base;
    }

    /** Root-relative addresses go through home_url(), so the Dutch (TranslatePress) site keeps visitors on /nl/. */
    public static function local_url(string $url): string {
        $url = trim($url);
        return ($url !== '' && $url[0] === '/' && strpos($url, '//') !== 0) ? home_url($url) : $url;
    }

    /** Classic relying party catalog page (the registered SSR main page). */
    public static function classic_catalog_url(): string {
        $path = '/ecosystem-explorer/relying-party-catalog/';
        if (class_exists('Fides_Catalog_Registry') && method_exists('Fides_Catalog_Registry', 'get')) {
            $config = Fides_Catalog_Registry::get('rp');
            if (is_array($config) && ! empty($config['pages']['main']) && is_string($config['pages']['main'])) {
                $path = $config['pages']['main'];
            }
        }
        return class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url($path) : home_url($path);
    }

    // ---------- Labels ----------

    public static function readiness_label(array $rp): string {
        $code = strtolower(trim((string) ($rp['readiness'] ?? '')));
        return self::READINESS_LABELS[ $code ] ?? ($code !== '' ? ucfirst(str_replace('-', ' ', $code)) : '');
    }

    /** Operational status (development, beta, live, deprecated) as recorded; '' when absent. */
    public static function status_code(array $rp): string {
        return strtolower(trim((string) ($rp['status'] ?? '')));
    }

    public static function status_label(array $rp): string {
        $code = self::status_code($rp);
        return $code !== '' ? self::t(ucfirst($code)) : '';
    }

    /** Logo of the record, else of its provider, else the favicon of the provider website (organization hotlink rules apply). */
    public static function logo_url(array $rp): string {
        $website = trim((string) ($rp['provider']['website'] ?? $rp['website'] ?? ''));
        $org_id  = trim((string) ($rp['orgId'] ?? ''));
        $org     = $org_id !== '' && class_exists('Fides_Organization_Design') ? Fides_Organization_Design::find($org_id) : null;
        $records = array(
            array('logoUri' => (string) ($rp['logo'] ?? ''), 'website' => $website),
            array('logoUri' => (string) ($rp['provider']['logo'] ?? ''), 'website' => $website),
        );
        if (is_array($org)) {
            $records[] = array('logoUri' => (string) ($org['logoUri'] ?? ''), 'website' => (string) ($org['website'] ?? $website));
            $website   = $website !== '' ? $website : (string) ($org['website'] ?? '');
        }
        foreach ($records as $record) {
            $url = (string) $record['logoUri'];
            if (class_exists('Fides_Organization_Overview') && method_exists('Fides_Organization_Overview', 'logo_url')) {
                $url = Fides_Organization_Overview::logo_url($record);
            }
            $url = class_exists('Fides_DS_Gallery') ? Fides_DS_Gallery::http_url($url) : (preg_match('#^https?://#i', $url) ? $url : '');
            if ($url !== '') {
                return $url;
            }
        }
        $website_url = class_exists('Fides_DS_Gallery') ? Fides_DS_Gallery::http_url($website) : $website;
        $host = strtolower((string) wp_parse_url($website_url, PHP_URL_HOST));
        return $host !== '' ? 'https://www.google.com/s2/favicons?domain=' . rawurlencode($host) . '&sz=128' : '';
    }

    /** Recorded interaction mode (proximity, remote or both), '' when absent. The listing script defaults a missing value to remote; the pilot leaves it out. */
    public static function interaction_code(array $rp): string {
        $mode = (string) ($rp['interactionMode'] ?? '');
        return isset(self::INTERACTION_LABELS[ $mode ]) ? $mode : '';
    }

    public static function interaction_label(string $code): string {
        return self::INTERACTION_LABELS[ $code ] ?? ucfirst($code);
    }

    public static function format_label(string $code): string {
        return self::FORMAT_LABELS[ $code ] ?? $code;
    }

    public static function sector_label(string $code): string {
        return self::SECTOR_LABELS[ $code ] ?? ucfirst(str_replace('_', ' ', $code));
    }

    public static function language_label(string $code): string {
        $code = strtolower(trim($code));
        if (self::is_dutch() && class_exists('Locale')) {
            $name = Locale::getDisplayLanguage($code, 'nl');
            if (is_string($name) && $name !== '' && $name !== $code) {
                return mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);
            }
        }
        return self::LANGUAGE_NAMES[ $code ] ?? strtoupper($code);
    }

    public static function country_code(array $rp): string {
        return strtoupper(trim((string) ($rp['country'] ?? '')));
    }

    public static function country_label(string $code): string {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return '';
        }
        $dutch = self::is_dutch() && class_exists('Locale');
        if ($dutch && $code === 'EU') {
            return 'Europese Unie';
        }
        if (! $dutch && isset(self::COUNTRY_NAMES[ $code ])) {
            return self::COUNTRY_NAMES[ $code ];
        }
        if (strlen($code) === 2 && class_exists('Locale')) {
            $name = Locale::getDisplayRegion('-' . $code, $dutch ? 'nl' : 'en');
            if (is_string($name) && $name !== '' && $name !== $code) {
                return $name;
            }
        }
        return $code;
    }

    public static function date_label(string $raw): string {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m)) {
            return '';
        }
        $month = (int) $m[2];
        $months = self::is_dutch() ? self::MONTHS_NL : self::MONTHS;
        return $month >= 1 && $month <= 12 ? (int) $m[3] . ' ' . $months[ $month - 1 ] . ' ' . $m[1] : '';
    }

    public static function updated_raw(array $rp): string {
        return (string) ($rp['updatedAt'] ?? $rp['fetchedAt'] ?? '');
    }

    public static function website_label(string $url): string {
        return (string) preg_replace(array('~^https?://~i', '~/$~'), '', trim($url));
    }

    /** @return list<string> Non-empty strings of a list field, in source order. */
    public static function strings(array $rp, string $field): array {
        $out = array();
        foreach ((array) ($rp[ $field ] ?? array()) as $value) {
            if (is_string($value) && trim($value) !== '') {
                $out[] = trim($value);
            }
        }
        return array_values(array_unique($out));
    }

    /** Recorded credential formats of the relying party. @return list<string> */
    public static function formats(array $rp): array {
        return self::strings($rp, 'vcFormat');
    }

    /** @return list<string> */
    public static function sectors(array $rp): array {
        return self::strings($rp, 'sectors');
    }

    // ---------- Accepted credentials ----------

    /**
     * Accepted credentials: the recorded labels paired with the catalog refs
     * by index, as the listing does. A row without a catalog reference stays
     * a plain row; a label is derived from the id only when none is recorded.
     *
     * @return list<array{label:string, ref_id:string}>
     */
    public static function accepted_credentials(array $rp): array {
        $labels = array_values((array) ($rp['acceptedCredentials'] ?? array()));
        $refs   = array_values((array) ($rp['acceptedCredentialRefs'] ?? array()));
        $rows   = array();
        $seen   = array();
        for ($i = 0, $n = max(count($labels), count($refs)); $i < $n; $i++) {
            $ref   = is_array($refs[ $i ] ?? null) ? trim((string) ($refs[ $i ]['credentialCatalogId'] ?? $refs[ $i ]['id'] ?? '')) : '';
            $ref   = strpos($ref, 'cred:') === 0 ? $ref : '';
            $label = is_string($labels[ $i ] ?? null) ? trim($labels[ $i ]) : '';
            if (($label === '' || strpos($label, 'cred:') === 0) && $ref !== '') {
                // The record carries only the catalog id: use the credential type's name, else the last id segment.
                $found = class_exists('Fides_Credential_Design') ? Fides_Credential_Design::find($ref) : null;
                if ($found !== null && trim((string) ($found['displayName'] ?? '')) !== '') {
                    $label = trim((string) $found['displayName']);
                } else {
                    $parts = explode(':', $ref);
                    $label = str_replace('-', ' ', (string) end($parts));
                }
            }
            if ($label === '') {
                continue;
            }
            // Format variants of one credential type (for example PID as mdoc and as SD-JWT VC) are one accepted credential.
            $key = $ref !== '' ? (class_exists('Fides_Credential_Design') ? Fides_Credential_Design::canonical_id($ref) : $ref) : strtolower($label);
            if (isset($seen[ $key ])) {
                continue;
            }
            $seen[ $key ] = true;
            $rows[]       = array('label' => $label, 'ref_id' => $ref);
        }
        return $rows;
    }

    /** Pilot credential-type URL for a catalog ref, or '' when the credential pilot does not know it. */
    public static function credential_url(string $ref_id): string {
        if ($ref_id === '' || ! class_exists('Fides_Credential_Design')) {
            return '';
        }
        $credential = Fides_Credential_Design::find($ref_id);
        if ($credential === null) {
            return '';
        }
        return Fides_Credential_Design::detail_url((string) $credential['id']);
    }

    /**
     * Distinct linked credential types the relying party accepts, by canonical id.
     *
     * @return array<string, string> canonical id => display name
     */
    public static function credential_types(array $rp): array {
        $types = array();
        foreach (self::accepted_credentials($rp) as $row) {
            if ($row['ref_id'] === '') {
                continue;
            }
            $canonical = class_exists('Fides_Credential_Design') ? Fides_Credential_Design::canonical_id($row['ref_id']) : $row['ref_id'];
            if (! isset($types[ $canonical ])) {
                $found = class_exists('Fides_Credential_Design') ? Fides_Credential_Design::find($canonical) : null;
                $types[ $canonical ] = $found !== null ? (string) $found['displayName'] : $row['label'];
            }
        }
        return $types;
    }

    /**
     * Wallets the relying party names (supportedWallets), each linked to the
     * wallet pilot detail when that wallet is in the wallet catalog.
     *
     * @return list<array{id:string, name:string, url:string}>
     */
    public static function wallets(array $rp): array {
        $rows = array();
        foreach ((array) ($rp['supportedWallets'] ?? array()) as $wallet) {
            if (is_string($wallet)) {
                $name = trim($wallet);
                $id   = '';
            } elseif (is_array($wallet)) {
                $id   = trim((string) ($wallet['walletCatalogId'] ?? $wallet['id'] ?? ''));
                $name = trim((string) ($wallet['name'] ?? $wallet['displayName'] ?? ''));
            } else {
                continue;
            }
            $found = self::catalog_wallet($id, $name);
            $url   = '';
            if (is_array($found)) {
                $id   = (string) ($found['id'] ?? $id);
                $url  = class_exists('Fides_Wallet_Design')
                    ? Fides_Wallet_Design::detail_url($id, Fides_Wallet_Design::pilot_detail_base())
                    : '';
                $name = $name !== '' ? $name : (string) ($found['name'] ?? $found['displayName'] ?? '');
            }
            $name = $name !== '' ? $name : $id;
            if ($name === '') {
                continue;
            }
            $rows[ $id !== '' ? $id : $name ] = array('id' => $id !== '' ? $id : $name, 'name' => $name, 'url' => $url);
        }
        return array_values($rows);
    }

    /**
     * Catalog wallet for a recorded id, or for an exact unique name when the record has no id.
     *
     * @return array<string, mixed>|null
     */
    private static function catalog_wallet(string $id, string $name): ?array {
        if (! class_exists('Fides_Wallet_Design')) {
            return null;
        }
        if ($id !== '') {
            $found = Fides_Wallet_Design::find($id);
            if ($found !== null) {
                return $found;
            }
        }
        $needle = strtolower(trim($name));
        if ($needle === '') {
            return null;
        }
        $matches = array();
        foreach (Fides_Wallet_Design::items() as $item) {
            if (strtolower(trim((string) ($item['name'] ?? ''))) === $needle) {
                $matches[] = $item;
            }
        }
        return count($matches) === 1 ? $matches[0] : null;
    }

    /** Organization pilot detail URL of the relying party's organization, or '' when it is not in the organization catalog. */
    public static function organization_url(array $rp): string {
        $org_id = trim((string) ($rp['orgId'] ?? ''));
        if ($org_id === '' || ! class_exists('Fides_Organization_Design') || Fides_Organization_Design::find($org_id) === null) {
            return '';
        }
        $base = Fides_Organization_Design::pilot_detail_base();
        return Fides_Organization_Design::detail_url($org_id, $base);
    }

    /**
     * Published use cases that link this relying party (links.rps refId),
     * alphabetical by title.
     *
     * @return list<array<string, mixed>>
     */
    public static function use_cases_for(string $id): array {
        if (self::$use_cases === null) {
            self::$use_cases = array();
            if (! class_exists('Fides_Use_Case_Design')) {
                return array();
            }
            foreach (Fides_Use_Case_Design::items() as $use_case) {
                foreach ((array) ($use_case['links']['rps'] ?? array()) as $link) {
                    $ref = is_array($link) ? trim((string) ($link['refId'] ?? '')) : '';
                    if ($ref !== '') {
                        self::$use_cases[ $ref ][ (string) $use_case['id'] ] = $use_case;
                    }
                }
            }
            $collator = class_exists('Collator') ? new Collator('en') : null;
            foreach (self::$use_cases as $key => $list) {
                $list = array_values($list);
                usort($list, static function ($a, $b) use ($collator) {
                    $x = (string) ($a['title'] ?? '');
                    $y = (string) ($b['title'] ?? '');
                    return $collator ? (int) $collator->compare($x, $y) : strcasecmp($x, $y);
                });
                self::$use_cases[ $key ] = $list;
            }
        }
        return self::$use_cases[ $id ] ?? array();
    }

    /**
     * One published use case whose id or title is the same label, or null when none or more than one match.
     *
     * @return array<string, mixed>|null
     */
    public static function use_case_matching_label(string $label): ?array {
        $key = self::use_case_key($label);
        if ($key === '') {
            return null;
        }
        $matches = self::use_case_label_index()[ $key ] ?? array();
        return count($matches) === 1 ? $matches[0] : null;
    }

    public static function use_case_key(string $value): string {
        $value = function_exists('mb_strtolower') ? mb_strtolower(trim($value)) : strtolower(trim($value));
        return trim((string) preg_replace('/[^a-z0-9]+/', '', $value));
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private static function use_case_label_index(): array {
        static $index = null;
        if ($index !== null) {
            return $index;
        }
        $index = array();
        if (! class_exists('Fides_Use_Case_Design')) {
            return $index;
        }
        foreach (Fides_Use_Case_Design::items() as $use_case) {
            if (! is_array($use_case)) {
                continue;
            }
            $keys = array(self::use_case_key((string) ($use_case['id'] ?? '')), self::use_case_key((string) ($use_case['title'] ?? '')));
            foreach (array_unique(array_filter($keys)) as $key) {
                $index[ $key ][] = $use_case;
            }
        }
        return $index;
    }

    // ---------- Rights ----------

    /** userCanEditCatalogItem(): signed in, and either an admin, a relying party of a non-Pro organization or its owner. */
    public static function can_edit(array $rp): bool {
        $access = Fides_Organization_Design::edit_access();
        if (! is_user_logged_in()) {
            return false;
        }
        if (! empty($access['isAdmin'])) {
            return true;
        }
        $org_id = trim((string) ($rp['orgId'] ?? ''));
        $org    = $org_id !== '' ? Fides_Organization_Design::find($org_id) : null;
        if ($org === null || ! Fides_Organization_Design::is_pro($org)) {
            return true;
        }
        return in_array($org_id, (array) ($access['ownedOrgIds'] ?? array()), true);
    }

    /** Update form link for this visitor, '' when denied. */
    public static function update_url(array $rp): string {
        if (! self::can_edit($rp) || ! function_exists('fides_rp_catalog_resolve_update_form_url')) {
            return '';
        }
        return add_query_arg('rp', rawurlencode((string) $rp['id']), fides_rp_catalog_resolve_update_form_url());
    }

    /** Sign-in route for guests; the update form itself keeps its own server-side check. */
    public static function sign_in_update_url(array $rp): string {
        if (is_user_logged_in() || ! class_exists('Fides_RP_Catalog_Submission_Forms')) {
            return '';
        }
        return Fides_RP_Catalog_Submission_Forms::form_login_url();
    }

    // ---------- Overview model ----------

    /**
     * Values of one filter group for a relying party.
     *
     * @return list<string>
     */
    public static function filter_values(array $rp, string $group): array {
        switch ($group) {
            case 'readiness':
                $value = strtolower(trim((string) ($rp['readiness'] ?? '')));
                return $value !== '' ? array($value) : array();
            case 'interaction':
                $value = self::interaction_code($rp);
                return $value !== '' ? array($value) : array();
            case 'country':
                $value = self::country_code($rp);
                return $value !== '' ? array($value) : array();
            case 'format':
                return self::formats($rp);
            case 'credential':
                return array_keys(self::credential_types($rp));
            case 'sector':
                return self::sector_codes($rp);
            case 'theme':
                return self::theme_bundle_codes($rp);
            case 'wallet':
                return array_map(static function (array $wallet): string {
                    return $wallet['id'];
                }, self::wallets($rp));
        }
        return array();
    }

    /** Label of one filter value. */
    public static function filter_label(string $group, string $value): string {
        switch ($group) {
            case 'readiness':
                return self::t(self::READINESS_LABELS[ $value ] ?? ucfirst(str_replace('-', ' ', $value)));
            case 'interaction':
                return self::t(self::interaction_label($value));
            case 'country':
                return self::country_label($value);
            case 'format':
                return self::format_label($value);
            case 'credential':
                $found = class_exists('Fides_Credential_Design') ? Fides_Credential_Design::find($value) : null;
                return $found !== null ? (string) $found['displayName'] : $value;
            case 'sector':
                return self::t(self::sector_label($value));
            case 'theme':
                $bundles = self::theme_bundles();
                return self::t(isset($bundles[ $value ]) ? $bundles[ $value ]['title'] : ucfirst(str_replace('_', ' ', $value)));
            case 'wallet':
                if (class_exists('Fides_Wallet_Design') && ($found = Fides_Wallet_Design::find($value)) !== null) {
                    return (string) ($found['name'] ?? $found['displayName'] ?? $value);
                }
                return $value;
        }
        return $value;
    }

    /**
     * Canonical sector codes the relying party lists itself (`sectors`; legacy names map to the current codes, `other` and
     * unknown values are dropped; the same rule as the organization pilot).
     *
     * @return list<string>
     */
    public static function sector_codes(array $rp): array {
        $codes = array();
        foreach (self::sectors($rp) as $raw) {
            $code = strtolower(trim((string) $raw));
            if (! isset(self::SECTOR_LABELS[ $code ]) && class_exists('Fides_Organization_Design')) {
                $mapped = Fides_Organization_Design::sector_codes(array('sectors' => array($code)));
                $code   = $mapped[0] ?? '';
            }
            if ($code !== '' && isset(self::SECTOR_LABELS[ $code ]) && ! in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }
        return $codes;
    }

    /** @var array<string, array{title:string, themeCodes:list<string>}>|null theme bundle code => title and catalog theme codes */
    private static ?array $theme_bundles = null;

    /**
     * Theme bundles of the Explore pages (use-case theme map), or none when the use-case plugin is not active.
     *
     * @return array<string, array{title:string, themeCodes:list<string>}>
     */
    public static function theme_bundles(): array {
        if (self::$theme_bundles === null) {
            self::$theme_bundles = array();
            $config = class_exists('Fides_Use_Case_Discovery_Shortcode') ? Fides_Use_Case_Discovery_Shortcode::theme_config() : array();
            foreach ((array) ($config['bundles'] ?? array()) as $row) {
                self::$theme_bundles[ (string) $row['code'] ] = array(
                    'title'      => (string) $row['title'],
                    'themeCodes' => array_values(array_map('strval', (array) $row['themeCodes'])),
                );
            }
        }
        return self::$theme_bundles;
    }

    /**
     * Theme bundles of the credential types the relying party accepts (credential catalog `themes` of each accepted type). A
     * relying party has no theme of its own.
     *
     * @return list<string>
     */
    public static function theme_bundle_codes(array $rp): array {
        $bundles = self::theme_bundles();
        if (! $bundles || ! class_exists('Fides_Credential_Design')) {
            return array();
        }
        $codes = array();
        foreach (array_keys(self::credential_types($rp)) as $id) {
            $found = Fides_Credential_Design::find($id);
            foreach ((array) ($found['themes'] ?? array()) as $theme) {
                foreach ($bundles as $bundle => $row) {
                    if (in_array((string) $theme, $row['themeCodes'], true)) {
                        $codes[ $bundle ] = true;
                    }
                }
            }
        }
        return array_keys($codes);
    }

    /** True when the overview can filter on this group in this installation (theme needs the use-case and credential pilot plugins). */
    public static function filter_available(string $group): bool {
        if ($group === 'theme') {
            return self::theme_bundles() !== array() && class_exists('Fides_Credential_Design');
        }
        return isset(self::FILTERS[ $group ]);
    }

    /**
     * Options of every filter group that has at least one value in the data,
     * with the number of relying parties per option (over the whole catalog).
     *
     * @return array<string, list<array{value:string, label:string, count:int}>>
     */
    public static function facets(array $items): array {
        $collator = class_exists('Collator') ? new Collator('en') : null;
        $out      = array();
        foreach (array_keys(self::FILTERS) as $group) {
            $counts = array();
            foreach ($items as $rp) {
                foreach (array_unique(self::filter_values($rp, $group)) as $value) {
                    $counts[ $value ] = ($counts[ $value ] ?? 0) + 1;
                }
            }
            $options = array();
            foreach ($counts as $value => $count) {
                $options[] = array('value' => (string) $value, 'label' => self::filter_label($group, (string) $value), 'count' => $count);
            }
            $order = $group === 'readiness' ? self::READINESS_ORDER : ($group === 'interaction' ? self::INTERACTION_ORDER : null);
            usort($options, static function ($a, $b) use ($collator, $order) {
                if ($order !== null) {
                    $x = array_search($a['value'], $order, true);
                    $y = array_search($b['value'], $order, true);
                    return ($x === false ? 99 : $x) <=> ($y === false ? 99 : $y);
                }
                return $collator ? (int) $collator->compare($a['label'], $b['label']) : strcasecmp($a['label'], $b['label']);
            });
            if ($options) {
                $out[ $group ] = $options;
            }
        }
        return $out;
    }

    /** Relying parties matching the search words, filters (OR within a group, AND between groups) and an optional id list. */
    public static function filter_items(array $items, string $search, array $selected, array $ids): array {
        $needle = function_exists('mb_strtolower') ? mb_strtolower($search) : strtolower($search);
        return array_values(array_filter($items, static function ($rp) use ($needle, $selected, $ids) {
            if ($ids && ! in_array((string) $rp['id'], $ids, true)) {
                return false;
            }
            foreach ($selected as $group => $values) {
                if ($values && ! array_intersect($values, self::filter_values($rp, $group))) {
                    return false;
                }
            }
            if ($needle === '') {
                return true;
            }
            $haystack = array(
                (string) $rp['name'],
                (string) ($rp['provider']['name'] ?? ''),
                (string) ($rp['description'] ?? ''),
                self::country_label(self::country_code($rp)),
            );
            foreach (self::accepted_credentials($rp) as $row) {
                $haystack[] = $row['label'];
            }
            foreach (self::wallets($rp) as $wallet) {
                $haystack[] = $wallet['name'];
            }
            foreach (self::strings($rp, 'features') as $feature) {
                $haystack[] = $feature;
            }
            $text = function_exists('mb_strtolower') ? mb_strtolower(implode(' ', $haystack)) : strtolower(implode(' ', $haystack));
            return strpos($text, $needle) !== false;
        }));
    }

    /** Sort keys: label. */
    public const SORTS = array(
        'readiness' => 'Readiness',
        'name'      => 'A–Z',
        'country'   => 'Country',
        'updated'   => 'Last updated',
    );

    public static function sort_items(array $items, string $sort): array {
        $collator = class_exists('Collator') ? new Collator('en') : null;
        $compare  = static function (string $a, string $b) use ($collator): int {
            return $collator ? (int) $collator->compare($a, $b) : strcasecmp($a, $b);
        };
        $rank = static function (array $rp): int {
            $index = array_search(strtolower(trim((string) ($rp['readiness'] ?? ''))), self::READINESS_ORDER, true);
            return $index === false ? 99 : (int) $index;
        };
        usort($items, static function ($a, $b) use ($sort, $compare, $rank) {
            $name = $compare((string) $a['name'], (string) $b['name']);
            if ($sort === 'readiness') {
                $diff = $rank($a) - $rank($b);
                return $diff !== 0 ? $diff : $name;
            }
            if ($sort === 'country') {
                $country = $compare(self::country_label(self::country_code($a)), self::country_label(self::country_code($b)));
                return $country !== 0 ? $country : $name;
            }
            if ($sort === 'updated') {
                return strcmp(self::updated_raw($b), self::updated_raw($a)) ?: $name;
            }
            return $name;
        });
        return $items;
    }

    /**
     * Dark "Contribute" band closing the overview (the shared use-case band with relying party actions). Rendered next to
     * the overview root.
     */
    public static function contribute_band_html(string $add_url, string $update_url): string {
        $actions = array();
        if ($add_url !== '') {
            $actions[] = array('Add relying party', $add_url);
        }
        if ($update_url !== '') {
            $actions[] = array('Update relying party', $update_url);
        }
        return Fides_Use_Case_Design::contribute_band(array(
            'id'      => 'fides-rp-contribute-title',
            'class'   => 'fides-org-contribute fides-rp-contribute',
            'actions' => $actions,
            'text'    => 'Use the FIDES forms to submit a relying party or request an update. A FIDES account is required. Submissions are reviewed before publication.',
            'note'    => 'We aggregate publicly available relying party metadata and information submitted by organizations themselves. FIDES Labs BV does not guarantee completeness, accuracy, or timeliness.',
            'data'    => 'https://github.com/FIDEScommunity/fides-rp-catalog',
            'email'   => 'catalog@fides.community',
        ));
    }
}
