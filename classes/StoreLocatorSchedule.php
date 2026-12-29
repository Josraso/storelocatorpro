<?php
/**
 * Horario estructurado de una tienda.
 *
 * Formato interno (JSON): {"1":[["09:00","14:00"],["17:00","20:30"]], ... ,"7":[]}
 * 1 = lunes, 7 = domingo. Un tramo que cierra antes de abrir termina al día siguiente
 * y uno que abre y cierra a la misma hora dura 24 horas.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class StoreLocatorSchedule
{
    const MAX_RANGES = 2;

    /**
     * @return array siempre con los días 1 a 7, o vacío si la tienda no tiene horario
     */
    public static function decode($json)
    {
        $raw = $json ? json_decode((string) $json, true) : null;
        if (!is_array($raw)) {
            return array();
        }

        $schedule = array();
        $any = false;
        for ($day = 1; $day <= 7; ++$day) {
            $schedule[$day] = array();
            if (empty($raw[$day]) || !is_array($raw[$day])) {
                continue;
            }
            foreach ($raw[$day] as $range) {
                if (is_array($range) && isset($range[0], $range[1]) && self::isTime($range[0]) && self::isTime($range[1])) {
                    $schedule[$day][] = array($range[0], $range[1]);
                    $any = true;
                }
            }
        }

        return $any ? $schedule : array();
    }

    public static function encode(array $schedule)
    {
        $clean = self::decode(json_encode($schedule));

        return $clean ? json_encode($clean) : '';
    }

    public static function isTime($time)
    {
        return is_string($time) && preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $time);
    }

    /**
     * Horario enviado desde el formulario: $post[día][tramo][o|c].
     *
     * @return array|string horario, o el motivo del error
     */
    public static function fromPost($post, array $dayNames)
    {
        $schedule = array();
        for ($day = 1; $day <= 7; ++$day) {
            $schedule[$day] = array();
            for ($i = 0; $i < self::MAX_RANGES; ++$i) {
                $open = isset($post[$day][$i]['o']) ? Tools::substr(trim((string) $post[$day][$i]['o']), 0, 5) : '';
                $close = isset($post[$day][$i]['c']) ? Tools::substr(trim((string) $post[$day][$i]['c']), 0, 5) : '';
                if ($open === '' && $close === '') {
                    continue;
                }
                if (!self::isTime($open) || !self::isTime($close)) {
                    return 'Horario del ' . $dayNames[$day] . ': cada tramo necesita la hora de apertura y la de cierre.';
                }
                $schedule[$day][] = array($open, $close);
            }
        }

        return $schedule;
    }

    /** Texto para el CSV: "1=09:00-14:00,17:00-20:30|6=10:00-14:00" */
    public static function toText($json)
    {
        $days = array();
        foreach (self::decode($json) as $day => $ranges) {
            if ($ranges) {
                $parts = array();
                foreach ($ranges as $range) {
                    $parts[] = $range[0] . '-' . $range[1];
                }
                $days[] = $day . '=' . implode(',', $parts);
            }
        }

        return implode('|', $days);
    }

    /**
     * @return string|false JSON (vacío si no hay horario) o false si el texto no es válido
     */
    public static function fromText($text)
    {
        $text = preg_replace('/\s+/', '', (string) $text);
        if ($text === '') {
            return '';
        }

        $schedule = array();
        foreach (explode('|', $text) as $chunk) {
            if (!preg_match('/^([1-7])=(.+)$/', $chunk, $m)) {
                return false;
            }
            foreach (explode(',', $m[2]) as $range) {
                // Excel quita a veces el cero inicial: 9:00 vale como 09:00
                $times = array();
                foreach (explode('-', $range) as $time) {
                    $times[] = str_pad($time, 5, '0', STR_PAD_LEFT);
                }
                if (count($times) !== 2 || !self::isTime($times[0]) || !self::isTime($times[1])) {
                    return false;
                }
                $schedule[(int) $m[1]][] = $times;
            }
        }

        return self::encode($schedule);
    }

    /**
     * Estado en este momento (zona horaria de la tienda PrestaShop).
     *
     * @return array|null null si no hay horario; si no, open, until (cierre), day y from (próxima apertura)
     */
    public static function status($json, $now = null)
    {
        $schedule = self::decode($json);
        if (!$schedule) {
            return null;
        }

        $now = $now === null ? time() : (int) $now;
        $today = (int) date('N', $now);
        $minute = (int) date('G', $now) * 60 + (int) date('i', $now);
        $yesterday = $today === 1 ? 7 : $today - 1;

        foreach (array(array($today, 0), array($yesterday, 1440)) as $check) {
            foreach ($schedule[$check[0]] as $range) {
                $start = self::minutes($range[0]);
                $end = self::minutes($range[1]);
                if ($end <= $start) {
                    $end += 1440;
                }
                $at = $minute + $check[1];
                if ($at >= $start && $at < $end) {
                    return array('open' => true, 'until' => $range[1], 'allday' => $range[0] === $range[1], 'day' => 0, 'from' => '');
                }
            }
        }

        for ($i = 0; $i <= 7; ++$i) {
            $day = ($today - 1 + $i) % 7 + 1;
            $next = null;
            foreach ($schedule[$day] as $range) {
                if (($i > 0 || self::minutes($range[0]) > $minute) && ($next === null || $range[0] < $next)) {
                    $next = $range[0];
                }
            }
            if ($next !== null) {
                return array('open' => false, 'until' => '', 'allday' => false, 'day' => $i === 0 ? 0 : $day, 'from' => $next);
            }
        }

        return array('open' => false, 'until' => '', 'allday' => false, 'day' => 0, 'from' => '');
    }

    /** openingHoursSpecification de schema.org */
    public static function toSchemaOrg($json)
    {
        $names = array(1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday');
        $spec = array();
        foreach (self::decode($json) as $day => $ranges) {
            foreach ($ranges as $range) {
                $allDay = $range[0] === $range[1];
                $spec[] = array(
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => 'https://schema.org/' . $names[$day],
                    'opens' => $allDay ? '00:00' : $range[0],
                    'closes' => $allDay ? '23:59' : $range[1],
                );
            }
        }

        return $spec;
    }

    protected static function minutes($time)
    {
        return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
    }
}
