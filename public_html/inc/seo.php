<?php
/**
 * Search and social tags for the public pages.
 * A page sets $seo before it includes header.php:
 *   $seo = ['title' => 'Programs', 'description' => '...', 'image' => 'content/images/x.jpg', 'noindex' => false];
 * Anything left out falls back to the site defaults below.
 */

const SITE_URL = 'https://ydi.edu.pk';
const SITE_NAME = 'YDI Swat - Youth Development Institute';
const SITE_DESCRIPTION = 'Youth Development Institute (YDI) Swat: in-house training in English proficiency, teacher development, computer literacy and IELTS, plus training and consultancy for schools in Swat and across Khyber Pakhtunkhwa.';
const SITE_LOGO = 'content/img/logo-school.png';

/**
 * Plain, single-line text of at most $length characters (for a meta description), cut on a word.
 */
function seoText(?string $html, int $length = 160): string
{
    $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    $cut = mb_substr($text, 0, $length - 1);
    $space = mb_strrpos($cut, ' ');

    return rtrim($space > $length * 0.6 ? mb_substr($cut, 0, $space) : $cut, ' ,.;:-') . '…';
}

/**
 * Absolute URL on the canonical host for a site-relative path.
 */
function seoUrl(string $path): string
{
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $path = ltrim($path, '/');
    $parts = explode('?', $path, 2);
    $encoded = implode('/', array_map('rawurlencode', explode('/', $parts[0])));

    return SITE_URL . '/' . $encoded . (isset($parts[1]) ? '?' . $parts[1] : '');
}

/**
 * The canonical URL of the current request: the script, plus its id (the only query a public page reads).
 */
function seoCanonical(): string
{
    $script = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    if ($script === 'index.php') {
        return SITE_URL . '/';
    }
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    return SITE_URL . '/' . $script . ($id > 0 ? '?id=' . $id : '');
}

/**
 * Print the title, description, canonical, Open Graph / Twitter tags and, on the home page, the organisation's structured data.
 *
 * @param array{title?:string,description?:string,image?:string,noindex?:bool,type?:string} $seo
 */
function seoHead(array $seo = []): void
{
    $title = trim((string) ($seo['title'] ?? ''));
    $fullTitle = $title === '' ? SITE_NAME : $title . ' | YDI Swat';
    $description = seoText($seo['description'] ?? '') ?: SITE_DESCRIPTION;
    $image = seoUrl($seo['image'] ?? SITE_LOGO);
    $canonical = seoCanonical();
    $type = $seo['type'] ?? 'website';
    $e = fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

    echo '<title>' . $e($fullTitle) . "</title>\n";
    echo '    <meta name="description" content="' . $e($description) . "\">\n";
    if (!empty($seo['noindex'])) {
        echo "    <meta name=\"robots\" content=\"noindex, follow\">\n";
    } else {
        echo '    <link rel="canonical" href="' . $e($canonical) . "\">\n";
    }
    echo '    <meta property="og:site_name" content="' . $e(SITE_NAME) . "\">\n";
    echo '    <meta property="og:type" content="' . $e($type) . "\">\n";
    echo '    <meta property="og:url" content="' . $e($canonical) . "\">\n";
    echo '    <meta property="og:title" content="' . $e($fullTitle) . "\">\n";
    echo '    <meta property="og:description" content="' . $e($description) . "\">\n";
    echo '    <meta property="og:image" content="' . $e($image) . "\">\n";
    echo "    <meta property=\"og:locale\" content=\"en_PK\">\n";
    echo "    <meta name=\"twitter:card\" content=\"summary_large_image\">\n";
    echo '    <meta name="twitter:title" content="' . $e($fullTitle) . "\">\n";
    echo '    <meta name="twitter:description" content="' . $e($description) . "\">\n";
    echo '    <meta name="twitter:image" content="' . $e($image) . "\">\n";

    if ($canonical === SITE_URL . '/') {
        $organisation = [
            '@context' => 'https://schema.org',
            '@type' => 'EducationalOrganization',
            'name' => 'Youth Development Institute (YDI) Swat',
            'alternateName' => 'YDI Swat',
            'url' => SITE_URL . '/',
            'logo' => seoUrl(SITE_LOGO),
            'description' => SITE_DESCRIPTION,
            'email' => 'info@ydi.edu.pk',
            'telephone' => '+92-946-725501',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'Building #05, Behind Girls Degree College, Saidu Sharif',
                'addressLocality' => 'Mingora, Swat',
                'addressRegion' => 'Khyber Pakhtunkhwa',
                'addressCountry' => 'PK',
            ],
            'sameAs' => ['https://www.facebook.com/YDISWAT/'],
        ];
        echo '    <script type="application/ld+json">' . json_encode($organisation, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . "</script>\n";
    }
}
