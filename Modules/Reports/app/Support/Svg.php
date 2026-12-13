<?php

namespace Modules\Reports\Support;

use Illuminate\Support\HtmlString;

/** 📈 رسم أعمدة SVG (من غير مكتبات) — الفترة دي أعمدة، واللي قبلها خط منقّط */
final class Svg
{
    public static function bars(array $labels, array $values, ?array $prev = null, string $color = '#DC2626'): HtmlString
    {
        $n = count($values);
        if ($n === 0) {
            return new HtmlString('');
        }
        $w = 900;
        $h = 240;
        $pl = 44;
        $pb = 28;
        $pt = 10;
        $max = max(1, max($values), $prev ? max($prev ?: [0]) : 0);
        $step = ($w - $pl - 8) / $n;
        $bw = max(2, $step * 0.7);
        $y = fn ($v) => $pt + ($h - $pt - $pb) * (1 - $v / $max);
        $out = "<svg viewBox=\"0 0 {$w} {$h}\" role=\"img\" style=\"width:100%;height:auto;direction:ltr\" xmlns=\"http://www.w3.org/2000/svg\">";
        foreach ([0, 0.5, 1] as $g) {
            $gy = round($y($max * $g), 1);
            $out .= "<line x1=\"{$pl}\" x2=\"{$w}\" y1=\"{$gy}\" y2=\"{$gy}\" stroke=\"currentColor\" stroke-opacity=\".12\"/>"
                . '<text x="' . ($pl - 6) . "\" y=\"" . ($gy + 4) . '" text-anchor="end" font-size="11" fill="currentColor" fill-opacity=".6">' . e(Fmt::v($max * $g, 'dec')) . '</text>';
        }
        $every = max(1, (int) ceil($n / 15));
        foreach ($values as $i => $v) {
            $x = $pl + $i * $step + ($step - $bw) / 2;
            $top = $y((float) $v);
            $bh = max(0, $h - $pb - $top);
            $tip = e(($labels[$i] ?? '') . ': ' . Fmt::v($v, 'dec') . ($prev ? ' (قبلها ' . Fmt::v($prev[$i] ?? 0, 'dec') . ')' : ''));
            $out .= '<rect x="' . round($x, 1) . '" y="' . round($top, 1) . '" width="' . round($bw, 1) . '" height="' . round($bh, 1) . "\" rx=\"2\" fill=\"{$color}\"><title>{$tip}</title></rect>";
            if ($i % $every === 0) {
                $out .= '<text x="' . round($x + $bw / 2, 1) . '" y="' . ($h - 8) . '" text-anchor="middle" font-size="11" fill="currentColor" fill-opacity=".6">' . e($labels[$i] ?? '') . '</text>';
            }
        }
        if ($prev) {
            $pts = [];
            foreach ($prev as $i => $v) {
                $pts[] = round($pl + $i * $step + $step / 2, 1) . ',' . round($y((float) $v), 1);
            }
            $out .= '<polyline points="' . implode(' ', $pts) . '" fill="none" stroke="currentColor" stroke-opacity=".55" stroke-width="2" stroke-dasharray="5 4"/>';
        }

        return new HtmlString($out . '</svg>');
    }
}
