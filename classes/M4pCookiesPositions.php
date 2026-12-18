<?php

/**
 * m4p_cookies
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Place of the corner window per screen width: the widths of m4p_core (phone, tablet and computer without it), and
 * for each a bottom corner with the distances from the bottom and from the side.
 */
class M4pCookiesPositions
{
    public const CONFIG = 'M4P_COOKIES_POSITIONS';
    public const CORNERS = ['bottom-left', 'bottom-right'];
    public const MAX_OFFSET_PX = 200;
    private const WINDOW_WIDTH_PX = 400;
    private const PHONE_BELOW_PX = 576;
    private const EDGE_PHONE_PX = 12;
    private const EDGE_PX = 24;

    /**
     * @return array<int, array{key: string, label: string, min: int, core: bool}>
     */
    public static function widths(): array
    {
        if (Module::isEnabled('m4p_core')) {
            Module::getInstanceByName('m4p_core');
            if (class_exists('M4pCoreBreakpoints')) {
                return array_map(static function (array $width): array {
                    return ['key' => (string) $width['key'], 'label' => (string) $width['label'], 'min' => (int) $width['min'], 'core' => true];
                }, M4pCoreBreakpoints::all());
            }
        }
        $translator = Context::getContext()->getTranslator();

        return [
            ['key' => 'phone', 'label' => $translator->trans('Phone', [], 'Modules.M4pcookies.Admin'), 'min' => 0, 'core' => false],
            ['key' => 'tablet', 'label' => $translator->trans('Tablet', [], 'Modules.M4pcookies.Admin'), 'min' => 720, 'core' => false],
            ['key' => 'desktop', 'label' => $translator->trans('Computer', [], 'Modules.M4pcookies.Admin'), 'min' => 1200, 'core' => false],
        ];
    }

    /**
     * @return array{corner: string, y: int, x: int}
     */
    public static function defaultPosition(int $minWidthPx): array
    {
        $edge = $minWidthPx < self::PHONE_BELOW_PX ? self::EDGE_PHONE_PX : self::EDGE_PX;

        return ['corner' => 'bottom-left', 'y' => $edge, 'x' => $edge];
    }

    /**
     * Every width in order with its position.
     *
     * @return array<int, array{key: string, label: string, min: int, core: bool, corner: string, y: int, x: int}>
     */
    public static function rows(): array
    {
        $stored = json_decode((string) Configuration::get(self::CONFIG), true);
        $stored = is_array($stored) ? $stored : [];
        $rows = self::widths();
        usort($rows, static function (array $a, array $b): int {
            return $a['min'] <=> $b['min'];
        });
        foreach ($rows as $i => $row) {
            $default = self::defaultPosition($row['min']);
            $position = is_array($stored[$row['key']] ?? null) ? $stored[$row['key']] : [];
            $rows[$i] += [
                'corner' => in_array($position['corner'] ?? '', self::CORNERS, true) ? (string) $position['corner'] : $default['corner'],
                'y' => max(0, min(self::MAX_OFFSET_PX, (int) ($position['y'] ?? $default['y']))),
                'x' => max(0, min(self::MAX_OFFSET_PX, (int) ($position['x'] ?? $default['x']))),
            ];
        }

        return $rows;
    }

    /**
     * Saves the posted editor; a form cut short before the marker after the widths changes nothing.
     *
     * @param mixed $raw name[<key>][corner|bottom|left|right], name[_sent]
     */
    public static function save($raw): void
    {
        if (!is_array($raw) || !isset($raw['_sent'])) {
            return;
        }
        $positions = [];
        foreach (self::widths() as $width) {
            $row = $raw[$width['key']] ?? null;
            if (!is_array($row)) {
                continue;
            }
            $corner = in_array($row['corner'] ?? '', self::CORNERS, true) ? (string) $row['corner'] : self::CORNERS[0];
            $side = substr($corner, strlen('bottom-'));
            $positions[$width['key']] = [
                'corner' => $corner,
                'y' => max(0, min(self::MAX_OFFSET_PX, (int) ($row['bottom'] ?? 0))),
                'x' => max(0, min(self::MAX_OFFSET_PX, (int) ($row[$side] ?? 0))),
            ];
        }
        Configuration::updateValue(self::CONFIG, (string) json_encode($positions));
    }

    /**
     * One media range per width, so a width never inherits from the previous one.
     */
    public static function css(): string
    {
        $rows = self::rows();
        $css = '';
        foreach ($rows as $i => $row) {
            $conditions = [];
            if ($row['min'] > 0) {
                $conditions[] = '(min-width: ' . $row['min'] . 'px)';
            }
            if (isset($rows[$i + 1])) {
                $conditions[] = '(max-width: ' . ($rows[$i + 1]['min'] - 0.02) . 'px)';
            }
            $left = $row['corner'] === 'bottom-left';
            $rules = '#m4p-cookies.m4p-cookies--popup{'
                . 'bottom:calc(' . $row['y'] . 'px + env(safe-area-inset-bottom, 0px));'
                . 'left:' . ($left ? $row['x'] . 'px' : 'auto') . ';'
                . 'right:' . ($left ? 'auto' : $row['x'] . 'px') . ';'
                . 'width:min(' . self::WINDOW_WIDTH_PX . 'px, calc(100% - ' . (2 * $row['x']) . 'px))}';
            $css .= $conditions ? '@media ' . implode(' and ', $conditions) . '{' . $rules . '}' : $rules;
        }

        return $css;
    }

    /**
     * Proportions of the page sketch in the back office: a phone, a tablet or a computer screen.
     *
     * @return array{0: int, 1: int}
     */
    public static function viewport(int $minWidthPx, ?int $nextMinWidthPx): array
    {
        if ($minWidthPx === 0) {
            return [390, 844];
        }
        $width = $nextMinWidthPx !== null ? (int) (($minWidthPx + $nextMinWidthPx) / 2) : max($minWidthPx + 240, 1440);

        return $width < 1100 ? [$width, (int) ($width * 1.33)] : [$width, (int) ($width * 0.625)];
    }

    /**
     * Size of the window at a width.
     *
     * @return array{0: int, 1: int}
     */
    public static function targetSize(int $minWidthPx, int $viewportWidthPx, int $offsetPx): array
    {
        return $minWidthPx < self::PHONE_BELOW_PX
            ? [max(120, $viewportWidthPx - 2 * $offsetPx), 330]
            : [self::WINDOW_WIDTH_PX, 280];
    }
}
