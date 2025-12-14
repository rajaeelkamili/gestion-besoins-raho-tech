<?php

/**
 * Fichier  : utils/DateHelper.php
 * Objet    : Fonctions d'aide pour le formatage de dates (time ago, format complet).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

class DateHelper
{
    /**
     * Retourne une chaîne "il y a X min/h/j" ou une date si trop ancien.
     *
     * @param string $datetime
     * @return string
     */
    public static function timeAgo($datetime)
    {
        $time = strtotime($datetime);
        $now  = time();
        $diff = $now - $time;

        if ($diff < 60) {
            return "À l'instant";
        } elseif ($diff < 3600) {
            return "Il y a " . floor($diff / 60) . " min";
        } elseif ($diff < 86400) {
            return "Il y a " . floor($diff / 3600) . " h";
        } elseif ($diff < 604800) {
            return "Il y a " . floor($diff / 86400) . " j";
        } else {
            return date("d/m/Y", $time);
        }
    }

    /**
     * Formate une date/heure au format français "d/m/Y à H:i".
     *
     * @param string $date
     * @return string
     */
    public static function format($date)
    {
        return date("d/m/Y à H:i", strtotime($date));
    }
}
