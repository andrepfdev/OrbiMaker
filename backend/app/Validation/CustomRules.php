<?php

namespace App\Validation;

class CustomRules
{
    /**
     * Como is_unique[] do CodeIgniter ignora soft delete, esta regra verifica
     * unicidade apenas entre registros ativos (deleted_at IS NULL), permitindo
     * reaproveitar valores de registros já excluídos.
     *
     * Uso: is_unique_active[tabela,campo,ignoreField,ignoreValue]
     */
    public function is_unique_active(?string $str, string $params, array $data, ?string &$error = null): bool
    {
        [$table, $field, $ignoreField, $ignoreValue] = array_pad(explode(',', $params), 4, null);

        $builder = \Config\Database::connect()
            ->table($table)
            ->where($field, $str)
            ->where('deleted_at', null);

        if ($ignoreField && $ignoreValue && preg_match('/^\{(\w+)\}$/', $ignoreValue) !== 1) {
            $builder->where("{$ignoreField} !=", $ignoreValue);
        }

        return $builder->countAllResults() === 0;
    }
}
