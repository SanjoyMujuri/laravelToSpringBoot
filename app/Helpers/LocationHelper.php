<?php

namespace App\Helpers;

use App\Models\District;
use App\Models\Block;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\Ward;

class LocationHelper
{
    /**
     * Load and parse master JS/JSON files from public/js/master-data/
     */
    public static function getJsonMasterMap(string $key): array
    {
        static $maps = [];
        if (isset($maps[$key])) {
            return $maps[$key];
        }

        $fileMap = [
            'districts' => public_path('js/master-data/districts.js'),
            'blocks'    => public_path('js/master-data/blocks.js'),
            'gps'       => public_path('js/master-data/gps.js'),
            'ulbs'      => public_path('js/master-data/ulbs.js'),
            'ulb_wards' => public_path('js/master-data/ulb_wards.js'),
        ];

        if (!isset($fileMap[$key]) || !file_exists($fileMap[$key])) {
            $maps[$key] = [];
            return [];
        }

        $content = file_get_contents($fileMap[$key]);
        $map = [];

        // Attempt JSON decode after normalizing JS object keys
        $jsonContent = preg_replace('/([{,]\s*)([a-zA-Z0-9_]+)\s*:/', '$1"$2":', $content);
        $jsonContent = preg_replace('/,\s*([}\]])/', '$1', $jsonContent);
        $start = strpos($jsonContent, '[');
        $end   = strrpos($jsonContent, ']');

        if ($start !== false && $end !== false && $end > $start) {
            $jsonStr = substr($jsonContent, $start, ($end - $start + 1));
            $arr = json_decode($jsonStr, true);
            if (is_array($arr)) {
                foreach ($arr as $item) {
                    if (isset($item['id'], $item['text'])) {
                        $map[(int)$item['id']] = trim($item['text']);
                    }
                }
            }
        }

        // Regex fallback if JSON decode didn't catch items
        if (empty($map)) {
            if (preg_match_all('/["\']?id["\']?\s*:\s*(\d+)\s*,\s*["\']?text["\']?\s*:\s*"([^"]+)"/i', $content, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $map[(int)$m[1]] = trim($m[2]);
                }
            }
        }

        $maps[$key] = $map;
        return $map;
    }

    public static function resolve(
        string $fieldName,
        $value,
        ?int $ruralUrban = null
    ) {
        if ($value === null || $value === '') {
            return '-';
        }
        $valInt = (int)$value;

        switch ($fieldName) {
            case 'district_id':
                $dMap = self::getJsonMasterMap('districts');
                if (isset($dMap[$valInt])) {
                    return $dMap[$valInt];
                }
                return District::where('id', $value)->value('name') ?? '-';

            case 'blockurban':
                if ($ruralUrban == 2) {
                    $bMap = self::getJsonMasterMap('blocks');
                    if (isset($bMap[$valInt])) {
                        return $bMap[$valInt];
                    }
                    return Block::where('id', $value)->value('name') ?? '-';
                } else {
                    $uMap = self::getJsonMasterMap('ulbs');
                    if (isset($uMap[$valInt])) {
                        return $uMap[$valInt];
                    }
                    return Municipality::where('id', $value)->value('name') ?? '-';
                }

            case 'gpward':
                if ($ruralUrban == 2) {
                    $gMap = self::getJsonMasterMap('gps');
                    if (isset($gMap[$valInt])) {
                        return $gMap[$valInt];
                    }
                    return Panchayat::where('id', $value)->value('name') ?? '-';
                } else {
                    $wMap = self::getJsonMasterMap('ulb_wards');
                    if (isset($wMap[$valInt])) {
                        return $wMap[$valInt];
                    }
                    return Ward::where('id', $value)->value('name') ?? '-';
                }

            case 'rural_urban':
                return $value == 2 ? 'Rural' : 'Urban';

            default:
                return $value;
        }
    }

    public static function resolveLgdNames($distCode, $blockCode = null, $gpCode = null)
    {
        static $distCache = [];
        static $blockCache = [];
        static $gpCache = [];

        // 1. District resolution
        $distName = null;
        if (!empty($distCode)) {
            if (!isset($distCache[$distCode])) {
                $dCode = (int)$distCode;
                $dMap = self::getJsonMasterMap('districts');
                if (isset($dMap[$dCode])) {
                    $distCache[$distCode] = $dMap[$dCode];
                } else {
                    $name = District::where('lgd_code', $dCode)->value('name');
                    if (!$name && $dCode <= 32767) {
                        $name = District::where('id', $dCode)->value('name');
                    }
                    $distCache[$distCode] = $name;
                }
            }
            $distName = $distCache[$distCode];
        }

        // 2. Block / Municipality resolution
        $blockName = null;
        if (!empty($blockCode)) {
            if (!isset($blockCache[$blockCode])) {
                $bCode = (int)$blockCode;
                $bMap = self::getJsonMasterMap('blocks');
                $uMap = self::getJsonMasterMap('ulbs');

                if (isset($bMap[$bCode])) {
                    $blockCache[$blockCode] = $bMap[$bCode];
                } elseif (isset($uMap[$bCode])) {
                    $blockCache[$blockCode] = $uMap[$bCode];
                } else {
                    $name = Block::where('lgd_code', $bCode)->value('name');
                    if (!$name && $bCode <= 32767) {
                        $name = Block::where('id', $bCode)->value('name');
                    }
                    if (!$name) {
                        $name = Municipality::where('lgd_code', $bCode)->value('name');
                        if (!$name && $bCode <= 32767) {
                            $name = Municipality::where('id', $bCode)->value('name');
                        }
                    }
                    $blockCache[$blockCode] = $name;
                }
            }
            $blockName = $blockCache[$blockCode];
        }

        // 3. GP / Ward resolution
        $gpName = null;
        if (!empty($gpCode)) {
            if (!isset($gpCache[$gpCode])) {
                $gCode = (int)$gpCode;
                $gMap = self::getJsonMasterMap('gps');
                $wMap = self::getJsonMasterMap('ulb_wards');

                if (isset($gMap[$gCode])) {
                    $gpCache[$gpCode] = $gMap[$gCode];
                } elseif (isset($wMap[$gCode])) {
                    $gpCache[$gpCode] = $wMap[$gCode];
                } else {
                    $name = Panchayat::where('lgd_code', $gCode)->value('name');
                    if (!$name && $gCode <= 32767) {
                        $name = Panchayat::where('id', $gCode)->value('name');
                    }
                    if (!$name) {
                        $name = Ward::where('lgd_code', $gCode)->value('name');
                        if (!$name && $gCode <= 32767) {
                            $name = Ward::where('id', $gCode)->value('name');
                        }
                    }
                    $gpCache[$gpCode] = $name;
                }
            }
            $gpName = $gpCache[$gpCode];
        }

        return [
            'district' => $distName,
            'block'    => $blockName,
            'gp'       => $gpName,
        ];
    }
}
