<?php

namespace App\Services\Rag;

/** Normalización y tokenización compartidas (sin dependencias externas). */
class RagTexto
{
    private const VACIAS = [
        'de','la','el','en','y','a','los','las','del','se','que','por','un','una','con','para','es','al',
        'lo','como','mas','o','su','sus','son','sin','sobre','este','esta','estos','estas','ser','no','si',
        'cual','cuales','cuantos','cuantas','que','qui','me','mi','le','les','ya','hay','fue','muy','tambien',
        'va','van','tiene','tienen','hace','hacen','puede','pueden','quien','quienes','cuanto','cuanta',
        'the','of','and','to','is',
    ];

    /** Sinónimos de dominio para expansión ligera de consultas (Advanced RAG). */
    private const EXPANSION = [
        'atencion' => ['retraso', 'alerta', 'riesgo', 'critico'],
        'inmediata' => ['retraso', 'alerta', 'riesgo', 'critico'],
        'inmediato' => ['retraso', 'alerta', 'riesgo', 'critico'],
        'urgente' => ['retraso', 'alerta', 'riesgo', 'critico'],
        'critico' => ['riesgo', 'alerta', 'retraso'],
        'problema' => ['retraso', 'riesgo', 'alerta'],
        'atraso' => ['retraso', 'vencido', 'hito'],
        'atrasado' => ['retraso', 'vencido', 'hito'],
        'atrasaron' => ['retraso', 'vencido', 'hito'],
        'demora' => ['retraso', 'vencido'],
        'demorado' => ['retraso', 'vencido'],
        'plata' => ['monto', 'presupuestal', 'gasto'],
        'dinero' => ['monto', 'presupuestal', 'gasto'],
        'costo' => ['monto', 'presupuestal', 'gasto'],
        'caro' => ['monto', 'cartera', 'presupuestal'],
        'costoso' => ['monto', 'cartera', 'presupuestal'],
        'barato' => ['monto', 'cartera', 'presupuestal'],
        'presupuesto' => ['presupuestal', 'desviacion', 'monto'],
        'encargado' => ['responsable'],
        'dueno' => ['responsable'],
        'cargo' => ['responsable'],
        'portafolio' => ['cartera', 'proyecto'],
    ];

    public static function normalizar(string $texto): string
    {
        $texto = mb_strtolower($texto, 'UTF-8');
        return strtr($texto, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n','à'=>'a','è'=>'e']);
    }

    /** @return array<string,int> término => frecuencia */
    public static function terminos(string $texto): array
    {
        $tokens = preg_split('/[^a-z0-9]+/', self::normalizar($texto), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $frecuencias = [];
        foreach ($tokens as $t) {
            $t = self::corregirRepetidas($t);
            if (strlen($t) < 2 || in_array($t, self::VACIAS, true)) {
                continue;
            }
            $t = self::raizSimple($t);
            $frecuencias[$t] = ($frecuencias[$t] ?? 0) + 1;
        }
        return $frecuencias;
    }

    /**
     * Términos de consulta expandidos con sinónimos gerenciales del dominio (sin alterar la indexación).
     * @return string[]
     */
    public static function expandirConsulta(string $pregunta): array
    {
        $base = array_keys(self::terminos($pregunta));
        $expandidos = $base;
        foreach ($base as $t) {
            if (isset(self::EXPANSION[$t])) {
                foreach (self::EXPANSION[$t] as $sin) {
                    $expandidos[] = self::raizSimple($sin);
                }
            }
        }
        return array_values(array_unique($expandidos));
    }

    /** Colapsa letras repetidas por error de tipeo en español (p. ej. aactuaalmente -> actualmente). */
    public static function corregirRepetidas(string $t): string
    {
        if (ctype_digit($t) || strlen($t) < 4) {
            return $t;
        }
        // 3 o más letras iguales seguidas siempre son error de tipeo.
        $t = preg_replace('/([a-z])\1{2,}/', '$1', $t) ?? $t;
        // Vocales a, i, u repetidas o consonantes no dobles en español.
        $t = preg_replace('/([aiubdfghjkmpqstvwxyz])\1+/', '$1', $t) ?? $t;
        return $t;
    }

    /**
     * Flexión ligera en español para mejorar coincidencia léxica BM25
     * (p. ej. proyectos->proyecto, riesgos->riesgo, retrasados->retraso, normas->norma).
     */
    private static function raizSimple(string $t): string
    {
        if (strlen($t) < 5 || ctype_digit($t)) {
            return $t;
        }
        if (str_starts_with($t, 'retras')) {
            return 'retraso';
        }
        if (str_ends_with($t, 'ciones') && strlen($t) > 7) {
            return substr($t, 0, -2); // desviaciones -> desviacion
        }
        if (str_ends_with($t, 'ces') && strlen($t) > 5) {
            return substr($t, 0, -3).'z'; // avances no entra (acaba en nces); matrices -> matriz
        }
        if (str_ends_with($t, 'es') && preg_match('/[lrndz]es$/', $t)) {
            return substr($t, 0, -2); // indicadores -> indicador, alertas no entra
        }
        if (str_ends_with($t, 's') && !str_ends_with($t, 'ss') && !str_ends_with($t, 'is')) {
            return substr($t, 0, -1); // proyectos -> proyecto, normas -> norma, hitos -> hito
        }
        return $t;
    }

    /** Neutraliza delimitadores para que un texto no pueda cerrar ni abrir etiquetas del prompt. */
    public static function neutralizarDelimitadores(string $texto): string
    {
        return str_replace(['<', '>'], ['‹', '›'], $texto);
    }
}
