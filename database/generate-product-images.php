<?php

declare(strict_types=1);

/**
 * Generates flat-illustration product images (SVG) for the seeded demo
 * catalog into public/assets/img/products/ as p<id>.svg.
 *
 * Run: php database/generate-product-images.php
 */

$outDir = dirname(__DIR__) . '/public/assets/img/products';
if (!is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}

// ---------- small drawing helpers ----------

function svgWrap(string $bg, string $body): string
{
    // Soft flat style: drop the black outline strokes from the artwork
    // (colored detail strokes, e.g. green stems, are kept).
    $body = str_replace(' stroke="#1E1A16"', '', $body);

    return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 450">
  <rect width="600" height="450" rx="28" fill="{$bg}"/>
  <ellipse cx="300" cy="392" rx="190" ry="26" fill="rgba(0,0,0,0.08)"/>
  {$body}
</svg>
SVG;
}

/** A snack-style pouch bag with a label. */
function bag(string $color, string $label, string $accent = '#1E1A16'): string
{
    return <<<SVG
  <g>
    <path d="M190 96 L410 96 L432 356 Q432 376 412 376 L188 376 Q168 376 168 356 Z" fill="{$color}" stroke="#1E1A16" stroke-width="7"/>
    <path d="M190 96 L410 96 L404 128 L196 128 Z" fill="#1E1A16" opacity="0.15"/>
    <rect x="212" y="200" width="176" height="86" rx="16" fill="#FFF7E8" stroke="#1E1A16" stroke-width="6"/>
    <text x="300" y="238" font-family="Arial Black, Arial, sans-serif" font-size="30" font-weight="900" text-anchor="middle" fill="{$accent}">{$label}</text>
    <text x="300" y="268" font-family="Arial, sans-serif" font-size="17" font-weight="bold" text-anchor="middle" fill="#1E1A16">GATEMART</text>
    <circle cx="300" cy="162" r="20" fill="#FFC53D" stroke="#1E1A16" stroke-width="5"/>
  </g>
SVG;
}

/** A tin can with a wrap label. */
function can(string $color, string $label): string
{
    return <<<SVG
  <g>
    <rect x="200" y="120" width="200" height="240" rx="18" fill="{$color}" stroke="#1E1A16" stroke-width="7"/>
    <ellipse cx="300" cy="124" rx="100" ry="26" fill="#C9CDD1" stroke="#1E1A16" stroke-width="7"/>
    <ellipse cx="300" cy="124" rx="74" ry="16" fill="#AEB3B8" stroke="#1E1A16" stroke-width="4"/>
    <rect x="200" y="200" width="200" height="88" fill="#FFF7E8" stroke="#1E1A16" stroke-width="6"/>
    <text x="300" y="238" font-family="Arial Black, Arial, sans-serif" font-size="28" font-weight="900" text-anchor="middle" fill="#1E1A16">{$label}</text>
    <text x="300" y="266" font-family="Arial, sans-serif" font-size="16" font-weight="bold" text-anchor="middle" fill="#E85D04">GATEMART</text>
  </g>
SVG;
}

/** A bottle with a label. */
function bottle(string $color, string $label, string $cap = '#1E1A16'): string
{
    return <<<SVG
  <g>
    <rect x="262" y="64" width="76" height="44" rx="10" fill="{$cap}" stroke="#1E1A16" stroke-width="6"/>
    <path d="M262 108 L338 108 L368 176 L368 344 Q368 372 340 372 L260 372 Q232 372 232 344 L232 176 Z" fill="{$color}" stroke="#1E1A16" stroke-width="7"/>
    <rect x="244" y="208" width="112" height="92" rx="14" fill="#FFF7E8" stroke="#1E1A16" stroke-width="6"/>
    <text x="300" y="246" font-family="Arial Black, Arial, sans-serif" font-size="24" font-weight="900" text-anchor="middle" fill="#1E1A16">{$label}</text>
    <text x="300" y="276" font-family="Arial, sans-serif" font-size="14" font-weight="bold" text-anchor="middle" fill="#E85D04">GATEMART</text>
  </g>
SVG;
}

/** A cloth sack (rice, flour). */
function sack(string $color, string $label): string
{
    return <<<SVG
  <g>
    <path d="M210 150 Q180 240 190 330 Q195 372 300 372 Q405 372 410 330 Q420 240 390 150 Q360 118 300 118 Q240 118 210 150 Z" fill="{$color}" stroke="#1E1A16" stroke-width="7"/>
    <path d="M250 120 L260 84 L340 84 L350 120" fill="none" stroke="#1E1A16" stroke-width="7" stroke-linecap="round"/>
    <rect x="256" y="86" width="88" height="26" rx="10" fill="#B4885A" stroke="#1E1A16" stroke-width="5"/>
    <rect x="220" y="208" width="160" height="90" rx="14" fill="#FFF7E8" stroke="#1E1A16" stroke-width="6"/>
    <text x="300" y="246" font-family="Arial Black, Arial, sans-serif" font-size="26" font-weight="900" text-anchor="middle" fill="#1E1A16">{$label}</text>
    <text x="300" y="276" font-family="Arial, sans-serif" font-size="15" font-weight="bold" text-anchor="middle" fill="#1B7A43">GATEMART</text>
  </g>
SVG;
}

/** A gable-top carton (milk, juice). */
function carton(string $color, string $label, string $accent): string
{
    return <<<SVG
  <g>
    <path d="M216 170 L300 134 L384 170 L384 360 Q384 376 368 376 L232 376 Q216 376 216 360 Z" fill="{$color}" stroke="#1E1A16" stroke-width="7"/>
    <path d="M216 170 L300 134 L384 170 L300 196 Z" fill="#FFF7E8" stroke="#1E1A16" stroke-width="6"/>
    <rect x="238" y="226" width="124" height="92" rx="14" fill="#FFF7E8" stroke="#1E1A16" stroke-width="6"/>
    <text x="300" y="264" font-family="Arial Black, Arial, sans-serif" font-size="24" font-weight="900" text-anchor="middle" fill="#1E1A16">{$label}</text>
    <text x="300" y="296" font-family="Arial, sans-serif" font-size="14" font-weight="bold" text-anchor="middle" fill="{$accent}">GATEMART</text>
  </g>
SVG;
}

/** A detergent-style box. */
function box(string $color, string $label): string
{
    return <<<SVG
  <g>
    <rect x="186" y="128" width="228" height="248" rx="14" fill="{$color}" stroke="#1E1A16" stroke-width="7"/>
    <rect x="186" y="128" width="228" height="42" rx="14" fill="#1E1A16" opacity="0.18"/>
    <circle cx="300" cy="205" r="26" fill="#FFC53D" stroke="#1E1A16" stroke-width="5"/>
    <rect x="212" y="248" width="176" height="86" rx="14" fill="#FFF7E8" stroke="#1E1A16" stroke-width="6"/>
    <text x="300" y="286" font-family="Arial Black, Arial, sans-serif" font-size="26" font-weight="900" text-anchor="middle" fill="#1E1A16">{$label}</text>
    <text x="300" y="316" font-family="Arial, sans-serif" font-size="15" font-weight="bold" text-anchor="middle" fill="#E85D04">GATEMART</text>
  </g>
SVG;
}

// ---------- fresh-food glyphs ----------

$glyphs = [
    'bananas' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7" stroke-linejoin="round">
    <path d="M160 300 Q170 180 262 128 Q252 236 196 318 Q174 322 160 300 Z" fill="#FFC53D"/>
    <path d="M226 322 Q230 190 324 122 Q322 238 262 334 Q238 338 226 322 Z" fill="#FFD95E"/>
    <path d="M296 330 Q306 196 398 140 Q392 252 330 340 Q308 344 296 330 Z" fill="#FFC53D"/>
    <rect x="382" y="118" width="34" height="30" rx="8" fill="#8A5A2B"/>
  </g>
SVG,
    'tomato' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7">
    <circle cx="240" cy="268" r="92" fill="#E8453C"/>
    <circle cx="384" cy="282" r="74" fill="#F2645C"/>
    <path d="M240 176 L218 148 M240 176 L262 148 M240 176 L240 140" stroke="#1B7A43" stroke-width="9" stroke-linecap="round"/>
    <path d="M206 192 Q240 164 274 192" fill="none" stroke="#1B7A43" stroke-width="9" stroke-linecap="round"/>
  </g>
SVG,
    'callaloo' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7" stroke-linejoin="round">
    <path d="M300 372 Q290 240 300 120" fill="none" stroke="#1B7A43" stroke-width="10"/>
    <path d="M300 180 Q210 120 170 180 Q210 240 300 220 Z" fill="#2E9E5B"/>
    <path d="M300 180 Q390 120 430 180 Q390 240 300 220 Z" fill="#1B7A43"/>
    <path d="M300 268 Q214 212 180 268 Q220 322 300 300 Z" fill="#1B7A43"/>
    <path d="M300 268 Q386 212 420 268 Q380 322 300 300 Z" fill="#2E9E5B"/>
    <rect x="252" y="330" width="96" height="40" rx="12" fill="#D9A05B"/>
  </g>
SVG,
    'yam' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7">
    <path d="M150 290 Q210 170 330 160 Q450 152 452 234 Q454 314 330 330 Q200 346 150 290 Z" fill="#8A5A2B"/>
    <path d="M196 262 Q240 218 300 212 M250 300 Q300 262 372 254" fill="none" stroke="#6B4320" stroke-width="8" stroke-linecap="round"/>
    <ellipse cx="438" cy="222" rx="26" ry="20" fill="#F3E2C7"/>
  </g>
SVG,
    'pepper' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7" stroke-linejoin="round">
    <path d="M214 232 Q196 330 300 348 Q404 330 386 232 Q368 198 300 204 Q232 198 214 232 Z" fill="#F77F00"/>
    <path d="M250 212 Q262 258 244 322 M300 206 Q306 268 300 338 M350 212 Q340 258 356 322" fill="none" stroke="#D96A00" stroke-width="8" stroke-linecap="round"/>
    <path d="M300 204 Q296 170 322 150" fill="none" stroke="#1B7A43" stroke-width="10" stroke-linecap="round"/>
    <path d="M276 196 Q300 178 324 196" fill="#2E9E5B"/>
  </g>
SVG,
    'chicken' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7">
    <path d="M176 198 Q160 320 286 338 Q400 350 416 272 Q428 204 342 178 Q232 148 176 198 Z" fill="#E8A express65B"/>
    <path d="M404 292 L452 330 Q470 348 452 362 Q436 374 420 356 L380 316" fill="#F3E2C7"/>
    <circle cx="452" cy="344" r="16" fill="#F3E2C7"/>
  </g>
SVG,
    'fish' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7" stroke-linejoin="round">
    <path d="M150 262 Q240 160 356 186 Q440 206 446 262 Q440 318 356 338 Q240 364 150 262 Z" fill="#E8453C"/>
    <path d="M446 262 L512 210 L496 262 L512 314 Z" fill="#F2645C"/>
    <circle cx="222" cy="244" r="12" fill="#1E1A16"/>
    <path d="M300 196 Q312 262 300 330 M356 206 Q366 262 356 320" fill="none" stroke="#C13830" stroke-width="7" stroke-linecap="round"/>
    <path d="M168 262 Q196 250 214 262 Q196 276 168 262" fill="#F2A49E"/>
  </g>
SVG,
    'oxtail' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7">
    <path d="M190 220 Q180 330 300 342 Q416 350 412 250 Q408 170 300 170 Q212 170 190 220 Z" fill="#9E3B2F"/>
    <circle cx="300" cy="256" r="46" fill="#F3E2C7"/>
    <circle cx="300" cy="256" r="18" fill="#D9A05B"/>
  </g>
SVG,
    'eggs' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7">
    <path d="M150 230 L450 230 L428 356 Q424 376 404 376 L196 376 Q176 376 172 356 Z" fill="#D9A05B"/>
    <ellipse cx="226" cy="222" rx="38" ry="48" fill="#FFF7E8"/>
    <ellipse cx="312" cy="222" rx="38" ry="48" fill="#F3E2C7"/>
    <ellipse cx="396" cy="222" rx="38" ry="48" fill="#FFF7E8"/>
  </g>
SVG,
    'cheese' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7" stroke-linejoin="round">
    <path d="M160 322 L300 170 L440 322 Z" fill="#FFC53D"/>
    <path d="M160 322 L440 322 L440 356 L160 356 Z" fill="#F0A500"/>
    <circle cx="300" cy="286" r="18" fill="#F0A500"/>
    <circle cx="256" cy="312" r="10" fill="#F0A500"/>
    <circle cx="348" cy="310" r="12" fill="#F0A500"/>
  </g>
SVG,
    'bread' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7">
    <path d="M160 250 Q160 178 300 178 Q440 178 440 250 L440 340 Q440 362 418 362 L182 362 Q160 362 160 340 Z" fill="#D9A05B"/>
    <path d="M208 206 Q230 186 258 200 M284 196 Q306 176 334 192 M360 200 Q382 182 408 198" fill="none" stroke="#B4885A" stroke-width="8" stroke-linecap="round"/>
  </g>
SVG,
    'bun' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7">
    <ellipse cx="300" cy="280" rx="150" ry="96" fill="#8A5A2B"/>
    <ellipse cx="300" cy="252" rx="150" ry="80" fill="#A66B33"/>
    <circle cx="248" cy="240" r="9" fill="#5C3A1E"/>
    <circle cx="316" cy="226" r="9" fill="#5C3A1E"/>
    <circle cx="362" cy="256" r="9" fill="#5C3A1E"/>
    <circle cx="276" cy="276" r="9" fill="#5C3A1E"/>
  </g>
SVG,
    'cocobread' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7">
    <path d="M160 300 Q160 208 300 208 Q440 208 440 300 L160 300 Z" fill="#E8C690"/>
    <path d="M160 300 Q160 342 300 342 Q440 342 440 300" fill="#D9A05B"/>
    <path d="M176 300 Q300 262 424 300" fill="none" stroke="#B4885A" stroke-width="7"/>
  </g>
SVG,
    'orange' => <<<SVG
  <g stroke="#1E1A16" stroke-width="7">
    <circle cx="300" cy="260" r="104" fill="#F77F00"/>
    <circle cx="300" cy="260" r="76" fill="#FFF7E8"/>
    <g fill="#FFB703">
      <path d="M300 260 L300 192 A68 68 0 0 1 358 226 Z"/>
      <path d="M300 260 L358 226 A68 68 0 0 1 358 294 Z"/>
      <path d="M300 260 L358 294 A68 68 0 0 1 300 328 Z"/>
      <path d="M300 260 L300 328 A68 68 0 0 1 242 294 Z"/>
      <path d="M300 260 L242 294 A68 68 0 0 1 242 226 Z"/>
      <path d="M300 260 L242 226 A68 68 0 0 1 300 192 Z"/>
    </g>
  </g>
SVG,
];

// Fix a typo-safe chicken glyph (regenerate cleanly).
$glyphs['chicken'] = <<<SVG
  <g stroke="#1E1A16" stroke-width="7">
    <path d="M176 198 Q160 320 286 338 Q400 350 416 272 Q428 204 342 178 Q232 148 176 198 Z" fill="#E8A65B"/>
    <path d="M404 292 L452 330 Q470 348 452 362 Q436 374 420 356 L380 316 Z" fill="#F3E2C7"/>
    <circle cx="452" cy="344" r="16" fill="#F3E2C7"/>
  </g>
SVG;

// ---------- product id => [background, artwork] ----------

$cream = '#FFF1D6'; $mint = '#DCEFD8'; $peach = '#FFE0C2'; $sky = '#D6E9F5'; $butter = '#FFE8A3';

$images = [
    1  => [$butter, $glyphs['bananas']],
    2  => [$mint,   $glyphs['tomato']],
    3  => [$cream,  $glyphs['callaloo']],
    4  => [$peach,  $glyphs['yam']],
    5  => [$mint,   $glyphs['pepper']],
    6  => [$peach,  $glyphs['chicken']],
    7  => [$sky,    $glyphs['fish']],
    8  => [$cream,  $glyphs['oxtail']],
    9  => [$sky,    carton('#FFFFFF', 'MILK', '#1B7A43')],
    10 => [$butter, $glyphs['eggs']],
    11 => [$cream,  $glyphs['cheese']],
    12 => [$butter, $glyphs['bread']],
    13 => [$peach,  $glyphs['bun']],
    14 => [$cream,  $glyphs['cocobread']],
    15 => [$mint,   sack('#F3E2C7', 'RICE')],
    16 => [$cream,  bag('#C13830', 'RED PEAS', '#C13830')],
    17 => [$butter, bottle('#FFC53D', 'OIL', '#E85D04')],
    18 => [$sky,    sack('#FFF7E8', 'FLOUR')],
    19 => [$peach,  can('#E8453C', 'MACKEREL')],
    20 => [$mint,   bottle('#BEE3F2', 'WATER', '#1B7A43')],
    21 => [$butter, carton('#F77F00', 'OJ', '#E85D04')],
    22 => [$cream,  bottle('#D9A05B', 'GINGER', '#8A5A2B')],
    23 => [$peach,  can('#5C3A1E', 'COFFEE')],
    24 => [$sky,    box('#2E9E5B', 'WASH')],
    25 => [$mint,   bottle('#FFE24A', 'DISH', '#1B7A43')],
    26 => [$cream,  <<<SVG
  <g stroke="#1E1A16" stroke-width="7">
    <circle cx="232" cy="230" r="74" fill="#FFF7E8"/><circle cx="232" cy="230" r="26" fill="#E6D8BD"/>
    <circle cx="372" cy="230" r="74" fill="#FFF7E8"/><circle cx="372" cy="230" r="26" fill="#E6D8BD"/>
    <circle cx="302" cy="330" r="74" fill="#FFF7E8"/><circle cx="302" cy="330" r="26" fill="#E6D8BD"/>
  </g>
SVG],
    27 => [$sky,    bottle('#FFFFFF', 'BLEACH', '#1E6FA8')],
    28 => [$butter, bag('#FFC53D', 'CHIPS', '#E85D04')],
    29 => [$mint,   bag('#2E9E5B', 'CRACKERS', '#1B7A43')],
    30 => [$peach,  bag('#F77F00', 'CHEEZY', '#E85D04')],
];

foreach ($images as $id => [$bg, $art]) {
    file_put_contents("{$outDir}/p{$id}.svg", svgWrap($bg, $art));
}

// Hero illustration: market basket with produce.
$hero = svgWrap('#FFB703', <<<SVG
  <g stroke="#1E1A16" stroke-width="7" stroke-linejoin="round">
    <path d="M140 230 L460 230 L420 370 Q416 386 400 386 L200 386 Q184 386 180 370 Z" fill="#B4885A"/>
    <path d="M140 230 L460 230 M172 268 L428 268 M186 310 L414 310 M198 348 L402 348" stroke="#8A5A2B" stroke-width="7"/>
    <path d="M196 230 Q186 150 300 136 Q414 150 404 230" fill="none" stroke="#8A5A2B" stroke-width="12"/>
    <circle cx="226" cy="206" r="44" fill="#E8453C"/>
    <path d="M226 162 Q232 146 248 142" fill="none" stroke="#1B7A43" stroke-width="8" stroke-linecap="round"/>
    <path d="M282 150 Q292 108 342 96 Q336 150 306 188 Q288 176 282 150 Z" fill="#FFC53D"/>
    <circle cx="368" cy="198" r="40" fill="#F77F00"/>
    <path d="M330 220 Q300 190 322 162 Q352 172 356 204" fill="#2E9E5B"/>
  </g>
SVG);
file_put_contents("{$outDir}/hero-basket.svg", $hero);

echo 'Generated ' . count($images) . " product images + hero into {$outDir}\n";
