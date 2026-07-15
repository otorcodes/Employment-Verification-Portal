<?php
/**
 * includes/functions.php
 *
 * Small, stateless display helpers shared by every page — admin and
 * public alike. Kept separate from employee_helpers.php (which does
 * database queries) so this file has zero DB dependency.
 */

declare(strict_types=1);

/** Escape helper for safe HTML output. */
function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Deterministic color from a small palette, based on a name. */
function avatar_color(string $seed): string
{
    $palette = ['#2554E0', '#0E9F6E', '#D97706', '#7C3AED', '#0891B2', '#DB2777'];
    return $palette[crc32($seed) % count($palette)];
}

function initials(string $first, string $last): string
{
    return strtoupper(substr($first, 0, 1) . substr($last, 0, 1));
}

/**
 * Inline SVG "photo" — initials on a colored disc, used whenever an
 * employee has no uploaded photo yet.
 */
function avatar_svg(string $first, string $last): string
{
    $letters = initials($first, $last);
    $color   = avatar_color($first . $last);

    return '<svg viewBox="0 0 80 80" role="img" aria-label="' . h("$first $last photo placeholder") . '" xmlns="http://www.w3.org/2000/svg">'
        . '<rect width="80" height="80" rx="40" fill="' . $color . '"/>'
        . '<text x="40" y="47" text-anchor="middle" font-family="Inter, sans-serif" font-size="28" font-weight="700" fill="#fff">' . h($letters) . '</text>'
        . '</svg>';
}

/**
 * Renders either the employee's uploaded photo or the initials-avatar
 * fallback. $photoPath is the value stored in employees.photo_path.
 */
function employee_photo_html(?string $photoPath, string $first, string $last, string $uploadUrl): string
{
    if ($photoPath) {
        return '<img src="' . h($uploadUrl . '/' . $photoPath) . '" alt="' . h("$first $last") . '" style="width:100%;height:100%;object-fit:cover;">';
    }

    return avatar_svg($first, $last);
}

/** Employment status -> pill class, used across admin tables and cards. */
function status_pill_class(string $status): string
{
    return match ($status) {
        'active'    => 'pill-blue',
        'inactive'  => 'pill-gray',
        'suspended' => 'pill-red',
        'terminated'=> 'pill-red',
        default     => 'pill-gray',
    };
}

/** Verification attempt result -> pill class. */
function verification_pill_class(string $result): string
{
    return $result === 'found' ? 'pill-blue' : 'pill-red';
}

function short_datetime(string $timestamp): string
{
    return date('d M, H:i', strtotime($timestamp));
}

function short_date(?string $timestamp): string
{
    return $timestamp ? date('d M Y', strtotime($timestamp)) : '—';
}
