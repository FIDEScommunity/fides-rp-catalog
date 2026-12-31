<?php
/**
 * Design-pilot CX helpers for the relying party catalog: pretty routes, SEO,
 * overview state, Learn links and catalog relations.
 *
 * @package fides-rp-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

trait Fides_RP_CX {

    public const DETAIL_PATH = '/relying-party/';
    public const CATALOG_REPOSITORY = 'https://github.com/FIDEScommunity/fides-rp-catalog';
    public const OVERVIEW_TITLE = 'Relying Parties';
    public const OVERVIEW_DESCRIPTION = 'Explore applications and services that request and verify digital credentials.';

    public const SORTS_CX = array(
        'rating'      => 'Likes',
        'lastUpdated' => 'Last updated',
        'az'          => 'A-Z',
        'readiness'   => 'Readiness',
    );

    public const GROUPS = array(
        'interaction'=> array('label' => 'Interaction', 'kind' => 'list', 'vocab' => 'interactionMode'),
        'readiness'  => array('label' => 'Readiness', 'kind' => 'list', 'vocab' => 'readiness'),
        'wallet'     => array('label' => 'Supported wallet', 'kind' => 'list', 'vocab' => 'supportedWallet'),
        'sector'     => array('label' => 'Sector', 'kind' => 'list', 'vocab' => 'sector'),
        'ecosystem'  => array('label' => 'Ecosystem', 'kind' => 'list', 'vocab' => 'ecosystem'),
        'theme'      => array('label' => 'Theme', 'kind' => 'list', 'vocab' => 'credentialTheme'),
        'country'    => array('label' => 'Country', 'kind' => 'list', 'vocab' => 'country'),
        'format'     => array('label' => 'VC format', 'kind' => 'list', 'vocab' => 'credentialFormat'),
        'protocol'   => array('label' => 'Presentation protocol', 'kind' => 'list', 'vocab' => 'presentationProtocol'),
        'profile'    => array('label' => 'Interop profile', 'kind' => 'list', 'vocab' => 'interopProfile'),
        'credential' => array('label' => 'Accepted credential', 'kind' => 'list', 'vocab' => 'credentialType'),
    );

    private const OPTION_LABELS_CX = array(
        'added'    => array('30' => 'Added last 30 days'),
        'video'    => array('yes' => 'Includes video'),
        'official' => array('yes' => 'Official listings only'),
    );

    private const LEARN_LINKS = array(
        array('The relying party', '/learn/topics/ecosystem-roles/the-relying-party/'),
        array('How credentials connect issuers, wallets and services', '/learn/topics/the-big-picture/how-credentials-connect/'),
        array('What should a service check when receiving a credential?', '/learn/topics/for-businesses/what-should-a-service-check-when-receiving-a-credential/'),
    );

    private const THEME_LABELS = array(
        'person_identity' => 'Person identity',
        'organizational_identity' => 'Organizational identity',
        'payments' => 'Payments',
        'compliance_reporting' => 'Compliance & reporting',
        'trade_documents' => 'Trade documents',
        'education' => 'Education',
        'digital_product_passports' => 'Digital product passports',
        'dataspaces' => 'Data spaces',
        'agentic_ai' => 'Agentic AI',
    );

    private const ECOSYSTEM_LABELS = array(
        'eudi_wallet' => 'EUDI Wallet',
        'uncefact' => 'UN/CEFACT',
        'gaia_x' => 'Gaia-X',
        'open_badges' => 'Open Badges',
        'iso_mdl' => 'ISO mDL',
        'india_stack' => 'India Stack',
    );

    /** @var array<string, array{count:int, mine:bool}> */
    private static array $likes = array();
    private static ?int $detail_page_id = null;
    private static ?string $listing_url = null;
    /** @var array<string, mixed>|null */
    private static ?array $vocabulary = null;
    /** @var list<array<string, mixed>>|null */
    private static ?array $issuer_items = null;
    /** @var array<string, array<string, mixed>>|null */
    private static ?array $credential_index = null;

    public static function bootstrap_cx(): void {
        add_action('wp_enqueue_scripts', array(__CLASS__, 'register_assets'), 24);
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_for_current_post'), 25);
        add_action('wp', array(__CLASS__, 'redirect_old_listing_path'), 0); // Before Yoast's attachment redirect.
        add_action('template_redirect', array(__CLASS__, 'redirect_to_detail_route'), 5);
        add_action('template_redirect', array(__CLASS__, 'prepare_canonical'), 20);
        add_filter('get_canonical_url', array(__CLASS__, 'filter_canonical_url'), 20, 2);
        add_filter('wpseo_frontend_presenters', array(__CLASS__, 'filter_yoast_presenters'), 20);
        add_filter('wpseo_robots_array', array(__CLASS__, 'filter_yoast_robots'), 20);
        add_filter('wp_sitemaps_posts_query_args', array(__CLASS__, 'filter_sitemap_query'), 20, 2);
        add_filter('wpseo_exclude_from_sitemap_by_post_ids', array(__CLASS__, 'filter_yoast_sitemap_exclusions'), 20);
        add_filter('document_title_parts', array(__CLASS__, 'filter_title_parts'), 20);
        add_filter('pre_get_document_title', array(__CLASS__, 'filter_document_title'), 30);
        add_filter('wp_robots', array(__CLASS__, 'filter_robots'), 20);
        add_filter('fides_catalog_seo_description_for', array(__CLASS__, 'filter_seo_description'), 20, 3);
        add_action('wp_head', array(__CLASS__, 'render_share_meta'), 99);
        add_action('wp_head', array(__CLASS__, 'render_og_locale'), 100);
        add_action('wp_head', array(__CLASS__, 'render_canonical'), 1);
        add_action('wp_head', array(__CLASS__, 'render_record_jsonld'), 30);
        foreach (array(
            'wpseo_title'               => 'filter_document_title',
            'wpseo_canonical'           => 'filter_yoast_canonical',
            'wpseo_metadesc'            => 'filter_yoast_description',
            'wpseo_opengraph_desc'      => 'filter_yoast_description',
            'wpseo_twitter_description' => 'filter_yoast_description',
            'wpseo_opengraph_title'     => 'filter_yoast_og_title',
            'wpseo_twitter_title'       => 'filter_yoast_og_title',
            'wpseo_opengraph_url'       => 'filter_yoast_canonical',
            'wpseo_twitter_url'         => 'filter_yoast_canonical',
            'wpseo_schema_webpage'      => 'filter_yoast_schema_webpage',
            'wpseo_schema_breadcrumb'   => 'filter_yoast_schema_breadcrumb',
        ) as $hook => $method) {
            add_filter($hook, array(__CLASS__, $method), 100);
        }
    }

    public static function available(): bool {
        return class_exists('Fides_DS_Detail_Top') && class_exists('Fides_DS_Gallery') && class_exists('Fides_CX_Shell');
    }

    public static function register_assets(): void {
        $css = FIDES_RP_CATALOG_PLUGIN_DIR . 'assets/rp-design.css';
        $js  = FIDES_RP_CATALOG_PLUGIN_DIR . 'assets/rp-design.js';
        if (class_exists('Fides_CX_Shell')) {
            Fides_CX_Shell::register();
        }
        $style_deps  = wp_style_is('fides-cx-shell', 'registered') ? array('fides-cx-shell') : array();
        $script_deps = wp_script_is('fides-cx-shell', 'registered') ? array('fides-cx-shell') : array();
        wp_register_style(self::STYLE_HANDLE, FIDES_RP_CATALOG_PLUGIN_URL . 'assets/rp-design.css', $style_deps, file_exists($css) ? (string) filemtime($css) : FIDES_RP_CATALOG_VERSION);
        wp_register_script(self::SCRIPT_HANDLE, FIDES_RP_CATALOG_PLUGIN_URL . 'assets/rp-design.js', $script_deps, file_exists($js) ? (string) filemtime($js) : FIDES_RP_CATALOG_VERSION, true);
    }

    public static function enqueue_for_current_post(): void {
        if (! is_singular()) {
            return;
        }
        $post = get_post();
        if ($post instanceof WP_Post && self::is_pilot_content((string) $post->post_content)) {
            self::enqueue();
        }
    }

    public static function is_pilot_content(string $content): bool {
        return has_shortcode($content, 'fides_rp_detail')
            || (has_shortcode($content, 'fides_rp_catalog') && strpos($content, 'design="pilot"') !== false);
    }

    public static function enqueue(): void {
        if (! wp_style_is(self::STYLE_HANDLE, 'registered')) {
            self::register_assets();
        }
        wp_enqueue_style('fides-design-system');
        wp_enqueue_script('fides-design-system');
        if (class_exists('Fides_CX_Shell')) {
            Fides_CX_Shell::enqueue();
        }
        wp_enqueue_style(self::STYLE_HANDLE);
        wp_enqueue_script(self::SCRIPT_HANDLE);
    }

    public static function translated(string $text, string $source = ''): string {
        $key = $source !== '' ? $source : $text;
        if (class_exists('Fides_CX_Shell')) {
            $from = Fides_CX_Shell::translated($text, $source);
            if ($from !== '' && trim($from) !== trim($key)) {
                return $from;
            }
        }
        return self::t($key);
    }

    public static function organization_name(array $rp): string {
        $org_id = trim((string) ($rp['orgId'] ?? ''));
        if ($org_id !== '' && class_exists('Fides_Organization_Design')) {
            $org = Fides_Organization_Design::find($org_id);
            if (is_array($org) && trim((string) ($org['name'] ?? '')) !== '') {
                return trim((string) $org['name']);
            }
        }
        return trim((string) ($rp['provider']['name'] ?? ''));
    }

    public static function website_url(array $rp): string {
        return self::http_url((string) ($rp['website'] ?? ''));
    }

    public static function documentation_url(array $rp): string {
        return self::http_url((string) ($rp['documentation'] ?? ''));
    }

    public static function test_credentials_url(array $rp): string {
        return self::http_url((string) ($rp['testCredentials'] ?? ''));
    }

    public static function api_endpoint_url(array $rp): string {
        return self::http_url((string) ($rp['apiEndpoint'] ?? ''));
    }

    public static function is_official(array $rp): bool {
        $tier = strtolower(trim((string) ($rp['catalogTier'] ?? '')));
        if ($tier !== '') {
            return $tier !== 'gratis' && $tier !== 'community';
        }
        $org = trim((string) ($rp['orgId'] ?? ''));
        if ($org === '' || ! class_exists('Fides_Organization_Design')) {
            return false;
        }
        $found = Fides_Organization_Design::find($org);
        return is_array($found) && Fides_Organization_Design::is_pro($found);
    }

    public static function listing_label(array $rp): string {
        return self::is_official($rp) ? 'Official Listing' : 'Community Listing';
    }

    public static function has_video(array $rp): bool {
        foreach ((array) ($rp['media']['videos'] ?? array()) as $row) {
            $url = is_array($row) ? (string) ($row['url'] ?? '') : (string) $row;
            if (self::http_url($url) !== '') {
                return true;
            }
        }
        return false;
    }

    public static function added_recently(array $rp): bool {
        $raw = trim((string) ($rp['firstSeenAt'] ?? $rp['createdAt'] ?? $rp['addedAt'] ?? ''));
        if ($raw === '') {
            return false;
        }
        $ts = strtotime($raw);
        return $ts !== false && $ts >= time() - 30 * DAY_IN_SECONDS;
    }

    public static function updated_ts(array $rp): int {
        $raw = trim((string) ($rp['updatedAt'] ?? ''));
        if ($raw === '') {
            return 0;
        }
        $ts = strtotime($raw);
        return $ts !== false ? (int) $ts : 0;
    }

    public static function updated_date(array $rp): string {
        $ts = self::updated_ts($rp);
        if ($ts <= 0) {
            return '';
        }
        $month = (int) gmdate('n', $ts);
        $names = self::is_dutch()
            ? array('januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december')
            : array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
        return gmdate('j', $ts) . ' ' . $names[ $month - 1 ] . ' ' . gmdate('Y', $ts);
    }

    public static function analytics_attrs(array $rp): string {
        if (! class_exists('Fides_CX_Shell')) {
            return '';
        }
        return Fides_CX_Shell::analytics_attrs(
            'rp',
            trim((string) ($rp['orgId'] ?? '')),
            self::organization_name($rp),
            (string) ($rp['id'] ?? ''),
            (string) ($rp['name'] ?? '')
        );
    }

    public static function like_count(string $id): int {
        return (int) (self::likes($id)['count'] ?? 0);
    }

    public static function prime_likes(array $ids): void {
        $missing = array();
        foreach ($ids as $id) {
            $id = (string) $id;
            if ($id !== '' && ! isset(self::$likes[ $id ])) {
                self::$likes[ $id ] = array('count' => 0, 'mine' => false);
                $missing[]          = $id;
            }
        }
        if (! $missing) {
            return;
        }
        foreach (array_chunk($missing, 50) as $chunk) {
            $request = new WP_REST_Request('GET', '/fides-catalog/v1/ratings/batch');
            $request->set_query_params(array('type' => 'rp', 'ids' => implode(',', $chunk)));
            $response = rest_do_request($request);
            if ($response->is_error()) {
                continue;
            }
            $data = $response->get_data();
            foreach (is_array($data['results'] ?? null) ? $data['results'] : array() as $id => $row) {
                if (isset(self::$likes[ $id ]) && is_array($row)) {
                    $likes = isset($row['likes']) ? (int) $row['likes'] : (int) ($row['count'] ?? 0);
                    self::$likes[ $id ] = array('count' => max(0, $likes), 'mine' => (int) ($row['my_like'] ?? 0) > 0 || (int) ($row['my_rating'] ?? 0) > 0);
                }
            }
        }
    }

    public static function likes(string $id): array {
        self::prime_likes(array($id));
        return self::$likes[ $id ] ?? array('count' => 0, 'mine' => false);
    }

    public static function like_login_url(string $return_to): string {
        $options = get_option('universal_openid4vp_options', array());
        if (is_array($options) && ! empty($options['loginUrl'])) {
            return esc_url_raw(add_query_arg('return_to', $return_to, (string) $options['loginUrl']));
        }
        return wp_login_url($return_to);
    }

    public static function default_state(): array {
        return array(
            'q'       => '',
            'sort'    => 'rating',
            'view'    => 'grid',
            'page'    => 1,
            'ids'     => array(),
            'filters' => array_fill_keys(array_keys(self::GROUPS), array()),
        );
    }

    /** Sector values that ?sector= links used before the current sector codes (same map as the classic catalog). */
    private const LEGACY_SECTOR_PARAMS = array(
        'government' => 'public_sector', 'travel' => 'mobility', 'hospitality' => 'retail', 'employment' => 'digital',
        'telecom' => 'digital', 'utilities' => 'energy', 'insurance' => 'finance', 'real-estate' => 'construction',
        'automotive' => 'mobility', 'entertainment' => 'retail', 'other' => 'digital',
    );

    public static function requested_state(): array {
        $state = self::default_state();
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $get = wp_unslash($_GET);
        // phpcs:enable
        $state['q']    = isset($get['q']) && is_string($get['q']) ? trim($get['q']) : (isset($get['search']) && is_string($get['search']) ? trim($get['search']) : '');
        $sort          = isset($get['sort']) && is_string($get['sort']) ? $get['sort'] : '';
        if ($sort === 'name') {
            $sort = 'az';
        }
        if ($sort === 'updated') {
            $sort = 'lastUpdated';
        }
        $state['sort'] = isset(self::SORTS_CX[ $sort ]) ? $sort : 'rating';
        $state['view'] = (isset($get['view']) && $get['view'] === 'list') ? 'list' : 'grid';
        $page          = isset($get[ self::PAGE_PARAM ]) && is_string($get[ self::PAGE_PARAM ]) ? (int) $get[ self::PAGE_PARAM ] : 1;
        $state['page'] = $page > 0 ? $page : 1;
        $ids           = isset($get['rps']) && is_string($get['rps']) ? $get['rps'] : '';
        $state['ids']  = array_values(array_unique(array_filter(array_map('trim', explode(',', $ids)), 'strlen')));
        $aliases       = array(
            'type'                      => 'readiness',
            'interactionMode'           => 'interaction',
            'supportedWallets'          => 'wallet',
            'sectors'                   => 'sector',
            'credentialEcosystems'      => 'ecosystem',
            'credentialThemes'          => 'theme',
            'vcFormat'                  => 'format',
            'presentationProtocols'     => 'protocol',
            'interoperabilityProfiles'  => 'profile',
            'addedLast30Days'           => 'added',
            'includesVideo'             => 'video',
            'officialOnly'              => 'official',
        );
        foreach ($aliases as $from => $to) {
            if (isset($get[ $from ]) && ! isset($get[ $to ])) {
                $get[ $to ] = $get[ $from ];
            }
        }
        if (isset($get['theme']) && ! isset($get['credentialThemes']) && is_string($get['theme']) && $get['theme'] !== '') {
            $get['theme'] = $get['theme'];
        }
        foreach (array_keys(self::GROUPS) as $group) {
            if (! isset($get[ $group ])) {
                continue;
            }
            $raw = is_array($get[ $group ]) ? $get[ $group ] : explode(',', (string) $get[ $group ]);
            $state['filters'][ $group ] = array_values(array_unique(array_filter(array_map(static function ($value) use ($group) {
                $value = is_string($value) ? trim($value) : '';
                if ($group === 'country') {
                    return strtoupper($value);
                }
                if (in_array($group, array('added', 'video', 'official'), true) && ($value === '1' || $value === 'true' || $value === 'yes' || $value === '30')) {
                    return $group === 'added' ? '30' : 'yes';
                }
                if ($group === 'sector') {
                    $value = strtolower($value);
                    return self::LEGACY_SECTOR_PARAMS[ $value ] ?? $value;
                }
                return $value;
            }, $raw), static function ($value) {
                return $value !== '' && $value !== 'none';
            })));
        }
        return $state;
    }

    public static function query_args(array $state): array {
        $args = array();
        if ($state['q'] !== '') {
            $args['q'] = $state['q'];
        }
        foreach ($state['filters'] as $group => $values) {
            if ($values) {
                $args[ $group ] = implode(',', $values);
            }
        }
        if ($state['ids']) {
            $args['rps'] = implode(',', $state['ids']);
        }
        if ($state['sort'] !== 'rating') {
            $args['sort'] = $state['sort'];
        }
        if ($state['view'] === 'list') {
            $args['view'] = 'list';
        }
        if ($state['page'] > 1) {
            $args[ self::PAGE_PARAM ] = $state['page'];
        }
        return $args;
    }

    public static function url_for(string $base, array $state): string {
        $args = self::query_args($state);
        return $args ? $base . '?' . str_replace('%2C', ',', http_build_query($args)) : $base;
    }

    public static function active_count(array $state): int {
        $count = $state['ids'] ? 1 : 0;
        foreach ($state['filters'] as $values) {
            $count += count($values);
        }
        return $count;
    }

    public static function group_values(array $rp, string $group): array {
        switch ($group) {
            case 'added':
                return self::added_recently($rp) ? array('30') : array();
            case 'video':
                return self::has_video($rp) ? array('yes') : array();
            case 'official':
                return self::is_official($rp) ? array('yes') : array();
            case 'readiness':
                $value = strtolower(trim((string) ($rp['readiness'] ?? '')));
                return $value !== '' ? array($value) : array();
            case 'interaction':
                $value = self::interaction_code($rp);
                return $value !== '' ? array($value) : array();
            case 'wallet':
                $ids = array();
                foreach (self::wallets($rp) as $wallet) {
                    if ($wallet['url'] !== '') {
                        $ids[] = $wallet['id'];
                    }
                }
                return $ids;
            case 'sector':
                return self::sector_codes($rp);
            case 'ecosystem':
                return self::ecosystem_codes($rp);
            case 'theme':
                return self::theme_codes($rp);
            case 'country':
                $value = self::country_code($rp);
                return $value !== '' ? array($value) : array();
            case 'format':
                return self::formats($rp);
            case 'protocol':
                return self::strings($rp, 'presentationProtocols');
            case 'profile':
                return self::strings($rp, 'interoperabilityProfiles');
            case 'credential':
                return array_keys(self::credential_types($rp));
        }
        return array();
    }

    public static function option_label(string $group, string $value): string {
        if (isset(self::OPTION_LABELS_CX[ $group ][ $value ])) {
            return self::translated(self::OPTION_LABELS_CX[ $group ][ $value ]);
        }
        if ($group === 'readiness') {
            return self::t(self::READINESS_LABELS[ $value ] ?? ucfirst(str_replace('-', ' ', $value)));
        }
        if ($group === 'interaction') {
            return self::t(self::interaction_label($value));
        }
        if ($group === 'country') {
            return self::country_label($value);
        }
        if ($group === 'format') {
            return self::format_label($value);
        }
        if ($group === 'sector') {
            return self::t(self::sector_label($value));
        }
        if ($group === 'theme') {
            return self::THEME_LABELS[ $value ] ?? ucfirst(str_replace('_', ' ', $value));
        }
        if ($group === 'ecosystem') {
            return self::ECOSYSTEM_LABELS[ $value ] ?? $value;
        }
        if ($group === 'credential') {
            $found = class_exists('Fides_Credential_Design') ? Fides_Credential_Design::find($value) : null;
            return $found !== null ? (string) $found['displayName'] : $value;
        }
        if ($group === 'wallet') {
            if (class_exists('Fides_Wallet_Design') && ($found = Fides_Wallet_Design::find($value)) !== null) {
                return (string) ($found['name'] ?? $found['displayName'] ?? $value);
            }
            return $value;
        }
        return $value;
    }

    private static function matches_search(array $rp, string $q): bool {
        if ($q === '') {
            return true;
        }
        $hay = array(
            (string) $rp['name'],
            self::organization_name($rp),
            (string) ($rp['description'] ?? ''),
            self::country_label(self::country_code($rp)),
        );
        foreach (self::accepted_credentials($rp) as $row) {
            $hay[] = $row['label'];
        }
        foreach (self::wallets($rp) as $wallet) {
            $hay[] = $wallet['name'];
        }
        foreach (self::strings($rp, 'features') as $feature) {
            $hay[] = $feature;
        }
        return mb_stripos(implode(' ', $hay), $q) !== false;
    }

    public static function matches(array $rp, array $state, string $skip = ''): bool {
        if ($state['ids'] && ! in_array((string) $rp['id'], $state['ids'], true)) {
            return false;
        }
        if (! self::matches_search($rp, $state['q'])) {
            return false;
        }
        foreach ($state['filters'] as $group => $selected) {
            if (! $selected || $group === $skip) {
                continue;
            }
            $own = self::group_values($rp, $group);
            if ((self::GROUPS[ $group ]['kind'] ?? 'list') === 'flags') {
                if (array_diff($selected, $own)) {
                    return false;
                }
            } elseif (! array_intersect($selected, $own)) {
                return false;
            }
        }
        return true;
    }

    public static function filter_items_cx(array $items, array $state): array {
        return array_values(array_filter($items, static function ($item) use ($state) {
            return self::matches($item, $state);
        }));
    }

    public static function facets_cx(array $items, array $state): array {
        $out = array();
        foreach (array_keys(self::GROUPS) as $group) {
            $all    = array();
            $counts = array();
            foreach ($items as $item) {
                $values = self::group_values($item, $group);
                foreach ($values as $value) {
                    $all[ $value ] = true;
                }
                if (! self::matches($item, $state, $group)) {
                    continue;
                }
                foreach ($values as $value) {
                    $counts[ $value ] = ($counts[ $value ] ?? 0) + 1;
                }
            }
            if (isset(self::OPTION_LABELS_CX[ $group ])) {
                $all = array_fill_keys(array_keys(self::OPTION_LABELS_CX[ $group ]), true);
            }
            $options = array();
            foreach (array_keys($all) as $value) {
                $options[] = array(
                    'value'  => (string) $value,
                    'label'  => self::option_label($group, (string) $value),
                    'count'  => (int) ($counts[ $value ] ?? 0),
                    'hidden' => empty($counts[ $value ]) && ! in_array((string) $value, $state['filters'][ $group ], true),
                );
            }
            usort($options, static function ($a, $b) {
                return strcasecmp($a['label'], $b['label']);
            });
            $out[ $group ] = $options;
        }
        return $out;
    }

    public static function sort_items_cx(array $items, array $state): array {
        return self::sorted_catalog($items, $state['sort']);
    }

    private static function sorted_catalog(array $items, string $sort): array {
        self::prime_likes(array_map(static function ($item) {
            return (string) $item['id'];
        }, $items));
        usort($items, static function ($a, $b) use ($sort) {
            $name = strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
            if ($sort === 'rating') {
                $diff = self::like_count((string) $b['id']) - self::like_count((string) $a['id']);
                return $diff !== 0 ? $diff : $name;
            }
            if ($sort === 'az') {
                return $name;
            }
            if ($sort === 'lastUpdated') {
                $diff = self::updated_ts($b) - self::updated_ts($a);
                return $diff !== 0 ? $diff : $name;
            }
            if ($sort === 'readiness') {
                $order = array('production', 'production-pilot', 'use-case-demo', 'technical-demo');
                $x = array_search(strtolower(trim((string) ($a['readiness'] ?? ''))), $order, true);
                $y = array_search(strtolower(trim((string) ($b['readiness'] ?? ''))), $order, true);
                $diff = ($x === false ? 99 : $x) - ($y === false ? 99 : $y);
                return $diff !== 0 ? $diff : $name;
            }
            return $name;
        });
        return $items;
    }

    public static function metrics(array $items): array {
        $countries = array();
        $added     = 0;
        foreach ($items as $item) {
            $code = self::country_code($item);
            if ($code !== '') {
                $countries[ $code ] = true;
            }
            if (self::added_recently($item)) {
                $added++;
            }
        }
        return array(
            'total'     => count($items),
            'countries' => count($countries),
            'added'     => $added,
        );
    }

    public static function client_index(array $items, array $state): array {
        $base            = $state;
        $base['filters'] = array_fill_keys(array_keys(self::GROUPS), array());
        $kept            = array_values(array_filter($items, static function ($item) use ($base) {
            return self::matches($item, $base);
        }));
        $ranks = array();
        foreach (array_keys(self::SORTS_CX) as $sort) {
            foreach (self::sorted_catalog($kept, $sort) as $pos => $item) {
                $ranks[ (string) $item['id'] ][ $sort ] = $pos;
            }
        }
        $rows = array();
        foreach ($kept as $item) {
            $id     = (string) $item['id'];
            $values = array();
            foreach (array_keys(self::GROUPS) as $group) {
                $values[ $group ] = self::group_values($item, $group);
            }
            $values['_'] = array(
                'id'   => $id,
                'logo' => self::logo_url($item) !== '',
                'add'  => self::added_recently($item),
                'rank' => $ranks[ $id ],
            );
            $rows[] = $values;
        }
        return array(
            'kinds'    => array_map(static function ($def) {
                return $def['kind'];
            }, self::GROUPS),
            'q'        => $state['q'],
            'ids'      => (bool) $state['ids'],
            'pageSize' => self::PAGE_SIZE,
            'items'    => $rows,
        );
    }

    /** @return list<string> */
    public static function theme_codes(array $rp): array {
        $codes = array();
        foreach (array_keys(self::credential_types($rp)) as $id) {
            $cred = self::credential_record($id);
            foreach ((array) ($cred['themes'] ?? array()) as $theme) {
                $theme = (string) $theme;
                if ($theme !== '' && isset(self::THEME_LABELS[ $theme ])) {
                    $codes[ $theme ] = true;
                }
            }
        }
        return array_keys($codes);
    }

    /** @return list<string> */
    public static function ecosystem_codes(array $rp): array {
        $codes = array();
        foreach (array_keys(self::credential_types($rp)) as $id) {
            $cred = self::credential_record($id);
            foreach ((array) ($cred['ecosystems'] ?? array()) as $eco) {
                $eco = (string) $eco;
                if ($eco !== '' && isset(self::ECOSYSTEM_LABELS[ $eco ])) {
                    $codes[ $eco ] = true;
                }
            }
        }
        return array_keys($codes);
    }

    /** @return array<string, mixed> */
    private static function credential_record(string $id): array {
        if (class_exists('Fides_Credential_Design')) {
            $found = Fides_Credential_Design::find($id);
            if (is_array($found)) {
                return $found;
            }
        }
        $index = self::credential_index();
        return $index[ $id ] ?? array();
    }

    /** @return array<string, array<string, mixed>> */
    private static function credential_index(): array {
        if (self::$credential_index !== null) {
            return self::$credential_index;
        }
        self::$credential_index = array();
        $paths = array();
        if (defined('FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR')) {
            $paths[] = FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'data/aggregated.json';
        }
        $paths[] = WP_PLUGIN_DIR . '/fides-credential-catalog/data/aggregated.json';
        foreach ($paths as $path) {
            if (! is_readable($path)) {
                continue;
            }
            $data = json_decode((string) file_get_contents($path), true);
            foreach ((array) ($data['attestationTypes'] ?? array()) as $row) {
                if (is_array($row) && ! empty($row['id'])) {
                    self::$credential_index[ (string) $row['id'] ] = $row;
                }
            }
            if (self::$credential_index) {
                break;
            }
        }
        return self::$credential_index;
    }

    /**
     * Issuers that offer a catalog-linked credential type this relying party accepts.
     * A shared credential type is not a direct integration.
     *
     * @return list<array<string, mixed>>
     */
    public static function issuers_for(array $rp): array {
        $wanted = array_fill_keys(array_keys(self::credential_types($rp)), true);
        if (! $wanted) {
            return array();
        }
        $out = array();
        foreach (self::issuer_items() as $issuer) {
            $ids = array();
            foreach ((array) ($issuer['credentialConfigurations'] ?? array()) as $config) {
                if (! is_array($config)) {
                    continue;
                }
                $ref = is_array($config['credentialCatalogRef'] ?? null) ? $config['credentialCatalogRef'] : array();
                $cid = trim((string) ($ref['id'] ?? ''));
                if ($cid !== '' && class_exists('Fides_Credential_Design')) {
                    $cid = Fides_Credential_Design::canonical_id($cid);
                }
                if ($cid !== '') {
                    $ids[ $cid ] = true;
                }
            }
            if (array_intersect_key($wanted, $ids)) {
                $out[] = $issuer;
            }
        }
        usort($out, static function ($a, $b) {
            return strcasecmp((string) ($a['displayName'] ?? ''), (string) ($b['displayName'] ?? ''));
        });
        return $out;
    }

    /** @return list<array<string, mixed>> */
    private static function issuer_items(): array {
        if (self::$issuer_items !== null) {
            return self::$issuer_items;
        }
        self::$issuer_items = array();
        if (class_exists('Fides_Issuer_Design') && method_exists('Fides_Issuer_Design', 'items')) {
            self::$issuer_items = Fides_Issuer_Design::items();
            return self::$issuer_items;
        }
        $paths = array(
            WP_PLUGIN_DIR . '/fides-issuer-catalog/data/aggregated.json',
        );
        foreach ($paths as $path) {
            if (! is_readable($path)) {
                continue;
            }
            $data = json_decode((string) file_get_contents($path), true);
            self::$issuer_items = is_array($data['issuers'] ?? null) ? $data['issuers'] : array();
            break;
        }
        return self::$issuer_items;
    }

    public static function issuer_url(string $id): string {
        if ($id === '') {
            return '';
        }
        if (class_exists('Fides_Issuer_Design') && method_exists('Fides_Issuer_Design', 'detail_url')) {
            return Fides_Issuer_Design::detail_url($id);
        }
        $base = self::local_catalog_url('fides_rp_catalog_issuer_catalog_url', '/ecosystem-explorer/issuer-catalog/');
        return $base === '' ? '' : add_query_arg('issuer', rawurlencode($id), $base);
    }

    public static function use_case_url(string $id): string {
        if ($id === '') {
            return '';
        }
        if (class_exists('Fides_Use_Case_Design') && method_exists('Fides_Use_Case_Design', 'detail_url')) {
            return Fides_Use_Case_Design::detail_url($id);
        }
        $base = self::local_catalog_url('fides_rp_catalog_use_case_catalog_url', '/ecosystem-explorer/use-cases/');
        return $base === '' ? '' : add_query_arg('usecase', rawurlencode($id), $base);
    }

    /** Only Learn pages that exist on this site. */
    public static function learn_links(): array {
        $out = array();
        foreach (self::LEARN_LINKS as $link) {
            $url = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url($link[1]) : home_url($link[1]);
            $id  = self::local_page_id($url);
            if ($id > 0) {
                $out[] = array(self::learn_page_title($id, $link[0]), $url);
            }
        }
        if (! $out) {
            // Sites without the Learn topic list still use the current Learn article when it is published.
            $url = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/learn/topics/ecosystem-roles/the-relying-party/') : home_url('/learn/topics/ecosystem-roles/the-relying-party/');
            $id  = self::local_page_id($url);
            if ($id > 0) {
                $out[] = array(self::learn_page_title($id, 'The relying party'), $url);
            }
        }
        return $out;
    }

    /** Post ID of a URL on this site, or 0 when there is no published destination. */
    private static function local_page_id(string $url): int {
        if ((string) wp_parse_url($url, PHP_URL_HOST) !== (string) wp_parse_url(home_url('/'), PHP_URL_HOST)) {
            return 0;
        }
        $id = url_to_postid($url);
        if ($id <= 0) {
            $path = (string) wp_parse_url($url, PHP_URL_PATH);
            $home = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
            if ($home !== '' && $home !== '/' && str_starts_with($path, untrailingslashit($home))) {
                $path = substr($path, strlen(untrailingslashit($home)));
            }
            $page = get_page_by_path(trim($path, '/'));
            $id   = $page instanceof WP_Post ? (int) $page->ID : 0;
        }
        return $id > 0 && get_post_status($id) === 'publish' ? $id : 0;
    }

    /** Listing of another catalog on this site: the saved URL if it exists here, else the standard page, else ''. */
    private static function local_catalog_url(string $option, string $path): string {
        foreach (array(trim((string) get_option($option, '')), home_url($path)) as $url) {
            if ($url !== '' && self::local_page_id($url) > 0) {
                return trailingslashit($url);
            }
        }
        return '';
    }

    /** Use the destination page title when available. */
    private static function learn_page_title(int $id, string $fallback): string {
        $title = trim(html_entity_decode(wp_strip_all_tags(get_the_title($id)), ENT_QUOTES, 'UTF-8'));
        return $title !== '' ? $title : $fallback;
    }

    public static function learn_url(): string {
        $links = self::learn_links();
        return $links ? $links[0][1] : '';
    }

    public static function submit_url(): string {
        $option = trim((string) get_option('fides_rp_catalog_submit_form_url', ''));
        if ($option !== '') {
            return esc_url_raw($option);
        }
        $posts = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'posts_per_page'   => 20,
            's'                => 'fides_rp_submit_form',
            'suppress_filters' => true,
        ));
        foreach ($posts as $post) {
            if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'fides_rp_submit_form')) {
                return (string) get_permalink($post);
            }
        }
        return home_url('/relying-parties-submit/');
    }

    public static function update_form_url(): string {
        return function_exists('fides_rp_catalog_resolve_update_form_url')
            ? (string) fides_rp_catalog_resolve_update_form_url()
            : home_url(FIDES_RP_CATALOG_DEFAULT_UPDATE_FORM_PATH);
    }

    public static function organization_catalog_url(): string {
        $path = '/organizations/';
        return class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url($path) : home_url($path);
    }

    public static function form_url(string $url, string $shortcode = ''): string {
        unset($shortcode);
        return self::local_url($url);
    }

    public static function vocabulary_entry_for(string $key): array {
        $entry = self::vocabulary()[ $key ] ?? null;
        return is_array($entry) ? $entry : array();
    }

    public static function vocabulary(): array {
        if (self::$vocabulary !== null) {
            return self::$vocabulary;
        }
        $path    = FIDES_RP_CATALOG_PLUGIN_DIR . 'assets/vocabulary.json';
        $decoded = file_exists($path) ? json_decode((string) file_get_contents($path), true) : null;
        $terms   = is_array($decoded) && isset($decoded['terms']) && is_array($decoded['terms']) ? $decoded['terms'] : array();
        if (class_exists('Fides_Credential_Design') && method_exists('Fides_Credential_Design', 'vocabulary')) {
            foreach (Fides_Credential_Design::vocabulary() as $key => $entry) {
                if (! isset($terms[ $key ]) && is_array($entry)) {
                    $terms[ $key ] = $entry;
                }
            }
        }
        self::$vocabulary = $terms;
        return self::$vocabulary;
    }

    public static function vocabulary_entry(string $raw): ?array {
        $raw   = trim($raw);
        $entry = $raw !== '' ? (self::vocabulary()[ $raw ] ?? null) : null;
        if (! is_array($entry) || trim((string) ($entry['description'] ?? '')) === '') {
            return null;
        }
        return array('key' => $raw, 'entry' => $entry);
    }

    public static function term_html(string $raw, string $label): string {
        $match = self::vocabulary_entry($raw);
        if ($match === null || ! class_exists('Fides_DS_Glossary')) {
            return esc_html($label);
        }
        return Fides_DS_Glossary::term($label, $match['key'], $match['entry']);
    }

    public static function http_url_public(string $url): string {
        return self::http_url($url);
    }

    public static function outbound_url(string $url): string {
        $url = self::http_url($url);
        if ($url === '' || ! apply_filters('fides_catalog_outbound_utm', true, 'rp')) {
            return $url;
        }
        $parts = wp_parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return $url;
        }
        $host = preg_replace('/^www\./', '', strtolower((string) $parts['host']));
        $own  = preg_replace('/^www\./', '', strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST)));
        if ($host === $own || $host === 'fides.community' || substr((string) $host, -16) === '.fides.community') {
            return $url;
        }
        parse_str((string) ($parts['query'] ?? ''), $query);
        if (array_key_exists('utm_source', $query)) {
            return $url;
        }
        return add_query_arg(array(
            'utm_source'   => 'fides.community',
            'utm_medium'   => 'referral',
            'utm_campaign' => 'rp_catalog',
        ), $url);
    }

    private static function http_url(string $url): string {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (class_exists('Fides_DS_Gallery')) {
            return Fides_DS_Gallery::http_url($url);
        }
        return preg_match('#^https?://#i', $url) ? $url : '';
    }

    // ---------- Routing ----------

    public static function requested_id(string $fallback = ''): string {
        $id = self::request_segment();
        if ($id === '' || strlen($id) > 240) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $query = isset($_GET['rp']) ? trim(rawurldecode((string) wp_unslash($_GET['rp']))) : '';
            if ($query !== '' && preg_match('/^[A-Za-z0-9][A-Za-z0-9._~:-]*$/', $query)) {
                return $query;
            }
            return trim($fallback);
        }
        return $id;
    }

    public static function request_segment(): string {
        $path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH);
        if (! preg_match('#(?:^|/)relying-party/([^/]+)/?$#', $path, $m)) {
            return '';
        }
        return trim(rawurldecode($m[1]));
    }

    public static function detail_page_id(): int {
        if (self::$detail_page_id !== null) {
            return self::$detail_page_id;
        }
        $filtered = apply_filters('fides_rp_detail_page_id', null);
        if (is_int($filtered)) {
            self::$detail_page_id = $filtered;
            return self::$detail_page_id;
        }
        self::pilot_detail_base();
        if (self::$detail_page_id === null) {
            self::$detail_page_id = 0;
        }
        return self::$detail_page_id;
    }

    public static function pilot_detail_base(): string {
        if (self::$pilot_detail_base !== null) {
            return self::$pilot_detail_base;
        }
        $filtered = apply_filters('fides_rp_pilot_detail_base', null);
        if (is_string($filtered)) {
            self::$pilot_detail_base = $filtered;
            if (self::$detail_page_id === null) {
                self::$detail_page_id = $filtered !== '' ? (int) url_to_postid($filtered) : 0;
            }
            return self::$pilot_detail_base;
        }
        $cached = (int) get_option('fides_rp_catalog_detail_page_id', 0);
        if ($cached > 0 && get_post_status($cached) === 'publish') {
            $post = get_post($cached);
            if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'fides_rp_detail')) {
                self::$detail_page_id    = $cached;
                self::$pilot_detail_base = (string) get_permalink($post);
                return self::$pilot_detail_base;
            }
        }
        self::$pilot_detail_base = '';
        self::$detail_page_id    = 0;
        $posts = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'posts_per_page'   => 20,
            'meta_key'         => '_fides_design_pilot',
            'meta_value'       => '1',
            'suppress_filters' => true,
        ));
        foreach ($posts as $post) {
            if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'fides_rp_detail')) {
                self::$detail_page_id    = (int) $post->ID;
                self::$pilot_detail_base = (string) get_permalink($post);
                update_option('fides_rp_catalog_detail_page_id', self::$detail_page_id, false);
                break;
            }
        }
        return self::$pilot_detail_base;
    }

    public static function is_detail_route(): bool {
        $path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH);
        return (bool) preg_match('#(^|/)relying-party/[^/]+/?$#', $path);
    }

    /**
     * The earlier /community-tools/ address has no page any more; WordPress would guess an image there.
     * Send it, with its query, to the listing. ?rp= then continues to the record.
     */
    public static function redirect_old_listing_path(): void {
        $request = (string) wp_unslash($_SERVER['REQUEST_URI'] ?? '');
        $path    = (string) wp_parse_url($request, PHP_URL_PATH);
        if (! preg_match('#(^|/)community-tools/relying-party-catalog/?$#', $path)) {
            return;
        }
        // get_page_by_path() also returns attachments; only a published page keeps the address.
        $page = get_page_by_path('community-tools/relying-party-catalog');
        if ($page instanceof WP_Post && $page->post_type === 'page' && $page->post_status === 'publish') {
            return;
        }
        $target = self::listing_url();
        $query  = (string) wp_parse_url($request, PHP_URL_QUERY);
        wp_safe_redirect($query !== '' ? $target . '?' . $query : $target, 301);
        exit;
    }

    public static function redirect_to_detail_route(): void {
        if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || is_feed()) {
            return;
        }
        $post    = is_singular() ? get_post() : null;
        $content = $post instanceof WP_Post ? (string) $post->post_content : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (! isset($_GET['rp']) && ! has_shortcode($content, 'fides_rp_detail') && ! self::is_detail_route()) {
            return;
        }
        if (self::detail_page_id() === 0) {
            return;
        }
        $is_detail = $post instanceof WP_Post && (int) $post->ID === self::detail_page_id();
        $id        = self::requested_id();
        if ($is_detail && self::is_detail_route()) {
            $item = $id !== '' ? self::find($id) : null;
            if ($item === null) {
                status_header(404);
                nocache_headers();
                return;
            }
            $path = (string) wp_parse_url((string) wp_unslash($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
            if ($path !== '' && substr($path, -1) !== '/') {
                wp_safe_redirect(self::detail_url((string) $item['id']), 301);
                exit;
            }
            return;
        }
        if ($content !== '' && (has_shortcode($content, 'fides_rp_update_form') || has_shortcode($content, 'fides_rp_submit_form'))) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $from_query = isset($_GET['rp']);
        if (! $from_query) {
            $id = '';
        }
        if ($is_detail && $id === '' && preg_match('/\[fides_rp_detail[^\]]*\bid="([^"]+)"/', $content, $m)) {
            $id = $m[1];
        }
        $item = $id !== '' ? self::find($id) : null;
        if ($item === null) {
            // Use-case records link an organization as ?rp=org:…; keep showing the overview for those, as before.
            if ($from_query && strpos($id, 'org:') === 0) {
                wp_safe_redirect(self::listing_url(), 302);
                exit;
            }
            if ($from_query && $id !== '') {
                status_header(404);
                nocache_headers();
            }
            return;
        }
        wp_safe_redirect(self::detail_url((string) $item['id']), 301);
        exit;
    }

    public static function detail_url(string $id, string $detail_base = ''): string {
        unset($detail_base);
        $item = self::find($id);
        $canonical = is_array($item) ? (string) $item['id'] : $id;
        if (self::detail_page_id() > 0) {
            return home_url(self::DETAIL_PATH . rawurlencode($canonical) . '/');
        }
        return add_query_arg('rp', rawurlencode($canonical), self::listing_url());
    }

    public static function listing_url(): string {
        if (self::$listing_url !== null) {
            return self::$listing_url;
        }
        $cached = (int) get_option('fides_rp_catalog_overview_page_id', 0);
        if ($cached > 0 && get_post_status($cached) === 'publish') {
            $post = get_post($cached);
            if ($post instanceof WP_Post
                && has_shortcode((string) $post->post_content, 'fides_rp_catalog')
                && strpos((string) $post->post_content, 'design="pilot"') !== false) {
                self::$listing_url = (string) get_permalink($post);
                return self::$listing_url;
            }
        }
        $posts = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'posts_per_page'   => 40,
            's'                => 'fides_rp_catalog',
            'suppress_filters' => true,
        ));
        foreach ($posts as $post) {
            if (! $post instanceof WP_Post) {
                continue;
            }
            $content = (string) $post->post_content;
            if (has_shortcode($content, 'fides_rp_catalog') && strpos($content, 'design="pilot"') !== false) {
                update_option('fides_rp_catalog_overview_page_id', (int) $post->ID, false);
                self::$listing_url = (string) get_permalink($post);
                return self::$listing_url;
            }
        }
        self::$listing_url = self::classic_catalog_url();
        return self::$listing_url;
    }

    // ---------- SEO ----------

    public static function render_og_locale(): void {
        if (defined('WPSEO_VERSION') || self::routed_record() === null) {
            return;
        }
        $locale = (string) get_locale();
        if (preg_match('/^[a-z]{2,3}_[A-Z]{2}$/', $locale)) {
            echo '<meta property="og:locale" content="' . esc_attr($locale) . "\" />\n";
        }
    }

    private static function on_detail_route(): bool {
        return self::is_detail_route() && is_page() && (int) get_queried_object_id() === self::detail_page_id();
    }

    /** The record page without a known record: the template page itself or an unknown /relying-party/{id}/. */
    private static function is_empty_record_view(): bool {
        $page     = self::detail_page_id();
        $template = $page > 0 && is_page() && (int) get_queried_object_id() === $page;
        return ($template || self::on_detail_route()) && self::routed_record() === null;
    }

    /**
     * Yoast prints its own robots tag. An empty record view must not be indexed.
     *
     * @param mixed $robots
     * @return mixed
     */
    public static function filter_yoast_robots($robots) {
        if (is_array($robots) && self::is_empty_record_view()) {
            $robots['index'] = 'noindex';
        }
        return $robots;
    }

    /**
     * The record page only renders through /relying-party/{id}/, so it stays out of the page sitemap.
     *
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    public static function filter_sitemap_query($args, $post_type) {
        $page = $post_type === 'page' ? self::detail_page_id() : 0;
        if ($page > 0) {
            $args['post__not_in'] = array_merge((array) ($args['post__not_in'] ?? array()), array($page));
        }
        return $args;
    }

    /**
     * @param mixed $ids
     * @return list<int>
     */
    public static function filter_yoast_sitemap_exclusions($ids): array {
        $ids  = is_array($ids) ? $ids : array();
        $page = self::detail_page_id();
        return $page > 0 ? array_merge($ids, array($page)) : $ids;
    }

    private static function on_overview_page(): bool {
        if (! is_singular()) {
            return false;
        }
        $post = get_post();
        return $post instanceof WP_Post
            && has_shortcode((string) $post->post_content, 'fides_rp_catalog')
            && strpos((string) $post->post_content, 'design="pilot"') !== false;
    }

    /** Number of pages of the unfiltered overview; 0 when the catalog data is not available. */
    private static function last_overview_page(): int {
        return (int) ceil(count(self::filter_items_cx(self::items(), self::requested_state())) / self::PAGE_SIZE);
    }

    private static function overview_url(): string {
        $post = get_post();
        return $post instanceof WP_Post ? (string) get_permalink($post) : '';
    }

    private static function overview_document_title(): string {
        $blog = trim((string) get_bloginfo('name'));
        return self::translated(self::OVERVIEW_TITLE) . ($blog !== '' ? ' - ' . $blog : '');
    }

    public static function meta_description(array $item): string {
        $raw = preg_replace('/\s+/', ' ', wp_strip_all_tags((string) ($item['description'] ?? '')));
        $raw = trim((string) $raw);
        if ($raw === '') {
            $raw = (string) ($item['name'] ?? '');
        }
        return mb_strlen($raw) > 160 ? rtrim(mb_substr($raw, 0, 157)) . '…' : $raw;
    }

    private static function core_prints_detail(): bool {
        if (! function_exists('fides_catalog_ssr_enabled') || ! fides_catalog_ssr_enabled() || ! class_exists('Fides_Catalog_Registry')) {
            return false;
        }
        $detected = Fides_Catalog_Registry::detect_current_detail_request();
        return is_array($detected) && ($detected['type'] ?? '') === 'rp';
    }

    private static function print_share_tags(string $title, string $description, string $url, string $type): void {
        echo "\n<!-- FIDES relying party catalog -->\n";
        if ($description !== '') {
            echo '<meta name="description" content="' . esc_attr($description) . "\" />\n";
            echo '<meta property="og:description" content="' . esc_attr($description) . "\" />\n";
            echo '<meta name="twitter:description" content="' . esc_attr($description) . "\" />\n";
        }
        echo '<meta property="og:type" content="' . esc_attr($type) . "\" />\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . "\" />\n";
        echo '<meta name="twitter:title" content="' . esc_attr($title) . "\" />\n";
        echo '<meta name="twitter:card" content="summary" />' . "\n";
        if ($url !== '') {
            echo '<meta property="og:url" content="' . esc_url($url) . "\" />\n";
        }
        echo "<!-- /FIDES relying party catalog -->\n";
    }

    /** @return array<string, mixed>|null */
    private static function routed_record(): ?array {
        if (! self::on_detail_route()) {
            return null;
        }
        $id = self::requested_id();
        return $id !== '' ? self::find($id) : null;
    }

    public static function filter_canonical_url($canonical_url, $post = null) {
        unset($post);
        if (self::on_detail_route()) {
            $item = self::routed_record();
            return $item !== null ? self::detail_url((string) $item['id']) : '';
        }
        if (self::on_overview_page()) {
            $plain = self::overview_url();
            if ($plain === '') {
                return $canonical_url;
            }
            return class_exists('Fides_CX_Shell') ? Fides_CX_Shell::overview_canonical_url($plain, self::PAGE_PARAM, self::last_overview_page()) : $plain;
        }
        return $canonical_url;
    }

    /** @param array<string, string> $parts */
    public static function filter_title_parts($parts) {
        if (! is_array($parts)) {
            return $parts;
        }
        if (self::on_overview_page()) {
            $parts['title'] = self::translated(self::OVERVIEW_TITLE);
            return $parts;
        }
        if (! self::on_detail_route()) {
            return $parts;
        }
        $item           = self::routed_record();
        $parts['title'] = $item !== null
            ? (string) $item['name'] . ' - ' . self::translated('Relying Parties')
            : self::translated('Relying party not found');
        return $parts;
    }

    public static function filter_document_title($title) {
        if (self::on_overview_page()) {
            return self::overview_document_title();
        }
        if (! self::on_detail_route() || ! is_string($title) || $title === '') {
            return $title;
        }
        $item = self::routed_record();
        if ($item === null) {
            return $title;
        }
        $sep   = apply_filters('document_title_separator', '-');
        $parts = array((string) $item['name'], self::translated('Relying Parties'));
        $blog  = trim((string) get_bloginfo('name'));
        if ($blog !== '') {
            $parts[] = $blog;
        }
        return implode(' ' . $sep . ' ', $parts);
    }

    public static function filter_yoast_canonical($url) {
        return (string) self::filter_canonical_url($url);
    }

    public static function filter_yoast_description($desc) {
        if (self::on_detail_route()) {
            $item = self::routed_record();
            if ($item === null) {
                return $desc;
            }
            $built = self::meta_description($item);
            return $built !== '' ? $built : $desc;
        }
        return self::on_overview_page() ? self::translated(self::OVERVIEW_DESCRIPTION) : $desc;
    }

    public static function filter_yoast_og_title($title) {
        if (self::on_detail_route()) {
            $item = self::routed_record();
            return $item !== null ? (string) $item['name'] : $title;
        }
        return self::on_overview_page() ? self::translated(self::OVERVIEW_TITLE) : $title;
    }

    public static function filter_yoast_schema_webpage($data) {
        if (! is_array($data)) {
            return $data;
        }
        $seo = self::seo_page();
        if ($seo === null) {
            return $data;
        }
        $url = $seo['url'];
        if (isset($data['@id'])) {
            $data['@id'] = $url . '#webpage';
        }
        $data['url']  = $url;
        $data['name'] = $seo['name'];
        if ($seo['description'] !== '') {
            $data['description'] = $seo['description'];
        } else {
            unset($data['description']);
        }
        unset($data['primaryImageOfPage'], $data['image'], $data['thumbnailUrl']);
        if (isset($data['breadcrumb']) && is_array($data['breadcrumb'])) {
            $data['breadcrumb']['@id'] = $url . '#breadcrumb';
        }
        if ($seo['record']) {
            $data['@type']      = 'ItemPage';
            $data['mainEntity'] = array('@id' => $url . '#entity');
        }
        if (isset($data['potentialAction']) && is_array($data['potentialAction'])) {
            foreach ($data['potentialAction'] as $i => $action) {
                if (! is_array($action) || ! isset($action['target'])) {
                    continue;
                }
                $data['potentialAction'][ $i ]['target'] = is_array($action['target']) ? array($url) : $url;
            }
        }
        return $data;
    }

    public static function filter_yoast_schema_breadcrumb($data) {
        if (! is_array($data)) {
            return $data;
        }
        $seo = self::seo_page();
        if ($seo === null) {
            return $data;
        }
        $data['@id'] = $seo['url'] . '#breadcrumb';
        if (! empty($data['itemListElement']) && is_array($data['itemListElement'])) {
            $last = count($data['itemListElement']) - 1;
            if (is_array($data['itemListElement'][ $last ])) {
                $data['itemListElement'][ $last ]['name'] = $seo['name'];
                unset($data['itemListElement'][ $last ]['item']);
            }
        }
        return $data;
    }

    private static function seo_canonical_url(): string {
        $seo = self::seo_page();
        return $seo !== null ? $seo['url'] : '';
    }

    /** @return array{url:string,name:string,description:string,record:bool}|null */
    private static function seo_page(): ?array {
        if (self::on_detail_route()) {
            $item = self::routed_record();
            if ($item === null) {
                return null;
            }
            return array(
                'url'         => self::detail_url((string) $item['id']),
                'name'        => (string) $item['name'],
                'description' => self::meta_description($item),
                'record'      => true,
            );
        }
        if (self::on_overview_page()) {
            $plain = self::overview_url();
            if ($plain === '') {
                return null;
            }
            $url = class_exists('Fides_CX_Shell') ? Fides_CX_Shell::overview_canonical_url($plain, self::PAGE_PARAM, self::last_overview_page()) : $plain;
            return array(
                'url'         => $url,
                'name'        => self::translated(self::OVERVIEW_TITLE),
                'description' => self::OVERVIEW_DESCRIPTION,
                'record'      => false,
            );
        }
        return null;
    }

    public static function prepare_canonical(): void {
        if (! defined('WPSEO_VERSION') || self::seo_canonical_url() === '') {
            return;
        }
        remove_action('wp_head', 'rel_canonical');
    }

    public static function filter_yoast_presenters($presenters) {
        if (! is_array($presenters) || self::seo_canonical_url() === '') {
            return $presenters;
        }
        return array_values(array_filter($presenters, static function ($presenter) {
            return ! is_object($presenter) || ! is_a($presenter, 'Yoast\\WP\\SEO\\Presenters\\Canonical_Presenter');
        }));
    }

    public static function render_canonical(): void {
        if (! defined('WPSEO_VERSION')) {
            return;
        }
        $url = self::seo_canonical_url();
        if ($url === '') {
            return;
        }
        echo '<link rel="canonical" href="' . esc_url($url) . "\" />\n";
    }

    public static function render_record_jsonld(): void {
        if (! self::on_detail_route() || self::core_prints_detail()) {
            return;
        }
        $item = self::routed_record();
        if ($item === null) {
            return;
        }
        $url  = self::detail_url((string) $item['id']);
        $data = array(
            '@context'    => 'https://schema.org',
            '@type'       => 'WebApplication',
            '@id'         => $url . '#entity',
            'name'        => (string) $item['name'],
            'description' => self::meta_description($item),
            'url'         => $url,
            'mainEntityOfPage' => array('@type' => 'WebPage', '@id' => $url . '#webpage'),
        );
        $website = self::website_url($item);
        if ($website !== '') {
            $data['sameAs'] = $website;
        }
        echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
    }

    public static function filter_seo_description($desc, $type = '', $item = array()) {
        if ($type !== 'rp' || ! is_array($item)) {
            return $desc;
        }
        $built = self::meta_description($item);
        return $built !== '' ? $built : $desc;
    }

    public static function render_share_meta(): void {
        if (defined('WPSEO_VERSION')) {
            return;
        }
        if (self::on_detail_route()) {
            $item = self::routed_record();
            if ($item === null || self::core_prints_detail()) {
                return;
            }
            self::print_share_tags((string) $item['name'], self::meta_description($item), self::detail_url((string) $item['id']), 'article');
            return;
        }
        if (self::on_overview_page()) {
            $plain = self::overview_url();
            $url   = ($plain !== '' && class_exists('Fides_CX_Shell'))
                ? Fides_CX_Shell::overview_canonical_url($plain, self::PAGE_PARAM, self::last_overview_page())
                : $plain;
            self::print_share_tags(self::translated(self::OVERVIEW_TITLE), self::translated(self::OVERVIEW_DESCRIPTION), $url, 'website');
        }
    }

    /** @param array<string, bool|string> $robots */
    public static function filter_robots($robots) {
        if (! is_array($robots)) {
            return $robots;
        }
        if (self::is_empty_record_view()) {
            $robots['noindex'] = true;
        }
        if (self::on_overview_page() && class_exists('Fides_CX_Shell')) {
            $robots = Fides_CX_Shell::robots_for_overview($robots, true);
        }
        return $robots;
    }
}
