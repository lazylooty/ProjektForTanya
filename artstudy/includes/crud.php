<?php
require_once __DIR__ . '/../config/entities.php';

function ent(string $key): array
{
    $E = entities();
    if (!isset($E[$key])) {
        http_response_code(404);
        exit('Неизвестный раздел');
    }
    return $E[$key] + ['key' => $key];
}

function lookup_options(string $key): array
{
    static $cache = [];
    return $cache[$key] ??= rows(lookups()[$key]);
}

function field_default(array $f)
{
    $d = $f['default'] ?? '';
    if ($d === 'today') return date('Y-m-d');
    if ($d === 'me_employee') return current_user()['id_employee'] ?? '';
    return $d;
}

function to_input_dt($v): string
{
    return $v ? date('Y-m-d\TH:i', strtotime((string)$v)) : '';
}

/** Забираем и нормализуем данные формы согласно описанию полей */
function collect_form(array $ent, ?array $current = null): array
{
    $data = [];
    foreach ($ent['fields'] as $name => $f) {
        $type = $f[1];
        $raw = $_POST[$name] ?? null;
        if ($type === 'bool') {
            $data[$name] = ($raw === '1' || $raw === 't' || $raw === 'true') ? 'true' : 'false';
            continue;
        }
        $raw = is_string($raw) ? trim($raw) : $raw;
        if ($type === 'number' && is_string($raw)) $raw = str_replace([' ', ','], ['', '.'], $raw);
        if ($type === 'datetime' && $raw) $raw = str_replace('T', ' ', $raw);
        if ($type === 'tel' && $raw !== '' && $raw !== null) $raw = preg_replace('/\D+/', '', $raw);
        $data[$name] = ($raw === '' || $raw === null) ? null : $raw;
    }
    return $data;
}

function validate_form(array $ent, array $data, ?int $id): array
{
    $errors = [];
    foreach ($ent['fields'] as $name => $f) {
        [$label, $type] = $f;
        $v = $data[$name];
        $isEmpty = ($v === null || $v === '');
        if (!empty($f['req']) && $isEmpty && !($type === 'password' && $id !== null)) {
            $errors[] = "Поле «{$label}» обязательно для заполнения.";
            continue;
        }
        if ($isEmpty || $type === 'bool') continue;

        if (isset($f['max']) && in_array($type, ['text', 'textarea', 'email', 'tel'], true) && mb_strlen((string)$v) > $f['max']) {
            $errors[] = "Поле «{$label}»: не более {$f['max']} символов.";
        }
        if ($type === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[] = "Поле «{$label}»: некорректный email.";
        if ($type === 'number') {
            if (!is_numeric($v)) { $errors[] = "Поле «{$label}»: нужно число."; continue; }
            if (isset($f['min']) && $v < $f['min']) $errors[] = "Поле «{$label}»: не меньше {$f['min']}.";
            if (isset($f['max']) && $v > $f['max']) $errors[] = "Поле «{$label}»: не больше {$f['max']}.";
        }
        if (in_array($type, ['date', 'datetime'], true)) {
            $ts = strtotime((string)$v);
            if ($ts === false) { $errors[] = "Поле «{$label}»: некорректная дата."; continue; }
            if (($f['maxdate'] ?? '') === 'today' && date('Y-m-d', $ts) > date('Y-m-d')) $errors[] = "Поле «{$label}»: дата не может быть в будущем.";
            if (($f['maxdate'] ?? '') === 'min_age' && date('Y-m-d', $ts) > max_birth_date()) $errors[] = "Поле «{$label}»: " . birth_limit_message();
        }
        if ($type === 'select') {
            if (isset($f['choices'])) {
                $allowed = array_map('strval', $f['choices']);
                // допускаем «старые» значения при редактировании
                if (!in_array((string)$v, $allowed, true) && $id === null) $errors[] = "Поле «{$label}»: недопустимое значение.";
            } elseif (isset($f['lookup'])) {
                // значение должно быть из списка (для «Принял платёж» — только бухгалтер)
                if (!ctype_digit((string)$v) || !in_array((int)$v, array_map('intval', array_column(lookup_options($f['lookup']), 'id')), true)) {
                    $errors[] = "Поле «{$label}»: выберите значение из списка.";
                }
            }
        }
    }
    return $errors;
}

function render_input(string $name, array $f, $value): void
{
    [$label, $type] = $f;
    $req = !empty($f['req']) ? ' required' : '';
    $attrs = '';
    if (isset($f['max']) && in_array($type, ['text', 'email', 'tel', 'textarea'], true)) $attrs .= ' maxlength="' . (int)$f['max'] . '"';
    if ($type === 'number') {
        foreach (['min', 'max', 'step'] as $a) if (isset($f[$a])) $attrs .= " $a=\"" . e($f[$a]) . '"';
    }
    if ($type === 'date' && ($f['maxdate'] ?? '') === 'today') $attrs .= ' max="' . date('Y-m-d') . '"';
    if ($type === 'date' && ($f['maxdate'] ?? '') === 'min_age') $attrs .= ' max="' . max_birth_date() . '"';

    echo '<div class="field"><label for="f_' . e($name) . '">' . e($label) . (!empty($f['req']) ? ' <span class="req">*</span>' : '') . '</label>';
    $id = 'id="f_' . e($name) . '" name="' . e($name) . '"';

    switch ($type) {
        case 'textarea':
            echo "<textarea $id$attrs>" . e($value) . '</textarea>';
            break;
        case 'bool':
            echo '<label class="check"><input type="checkbox" name="' . e($name) . '" value="1"' . (is_true($value) ? ' checked' : '') . '> Да</label>';
            break;
        case 'datetime':
            $warn = isset($f['warn_future']) ? ' data-warn-future="' . (int)$f['warn_future'] . '"' : '';
            echo "<input type=\"datetime-local\" $id value=\"" . e(to_input_dt($value)) . "\"$req$warn>";
            if ($warn) echo '<div class="hint warn" data-warn-note hidden></div>';
            break;
        case 'date':
            echo "<input type=\"date\" $id value=\"" . e($value) . "\"$attrs$req>";
            break;
        case 'password':
            echo "<input type=\"password\" $id minlength=\"6\" autocomplete=\"new-password\"" . (!empty($f['req']) ? $req : '') . '>';
            break;
        case 'select':
            echo "<select $id$req>";
            if (empty($f['req']) || !empty($f['blank'])) echo '<option value="">—</option>';
            if (isset($f['lookup'])) {
                foreach (lookup_options($f['lookup']) as $o) {
                    echo '<option value="' . (int)$o['id'] . '"' . ((string)$value === (string)$o['id'] ? ' selected' : '') . '>' . e($o['label']) . '</option>';
                }
            } else {
                $choices = $f['choices'];
                if ($value !== '' && $value !== null && !in_array((string)$value, array_map('strval', $choices), true)) $choices[] = $value;
                foreach ($choices as $c) {
                    $lab = $f['choice_labels'][$c] ?? $c;
                    echo '<option value="' . e($c) . '"' . ((string)$value === (string)$c ? ' selected' : '') . '>' . e($lab) . '</option>';
                }
            }
            echo '</select>';
            break;
        default:
            $t = in_array($type, ['email', 'tel', 'number'], true) ? $type : 'text';
            echo "<input type=\"$t\" $id value=\"" . e($value) . "\"$attrs$req>";
    }
    if (!empty($f['hint'])) echo '<div class="hint">' . e($f['hint']) . '</div>';
    echo '</div>';
}

function format_cell($v, ?string $fmt, array $row = []): string
{
    switch ($fmt) {
        case 'date':     return e(fdate($v));
        case 'datetime': return e(fdatetime($v));
        case 'money':    return e(money($v));
        case 'bool':     return $v === null ? '—' : (is_true($v) ? '<span class="badge accent">Да</span>' : '<span class="badge">Нет</span>');
        case 'issued':   return is_true($v) ? '<span class="badge warn">выдан</span>' : '<span class="badge ok">на складе</span>';
        case 'role':     return '<span class="badge accent">' . e(ROLE_LABELS[$v] ?? $v) . '</span>';
        case 'groupcount':
            $n = (int)$v;
            return $n >= 20 ? '<span class="badge bad">' . $n . ' / 20</span>' : '<span class="badge">' . $n . ' / 20</span>';
        case 'returnstatus':
            if ($v) return '<span class="badge ok">возвращён ' . e(fdate($v)) . '</span>';
            return ($row['planned_return_date'] ?? '9999') < date('Y-m-d') ? '<span class="badge bad">просрочен</span>' : '<span class="badge warn">на руках</span>';
        default:         return $v === null || $v === '' ? '<span class="muted">—</span>' : e($v);
    }
}


function humanize_ahead(string $when): string
{
    $d = (new DateTime('now'))->diff(new DateTime($when));
    $parts = [];
    if ($d->y) $parts[] = $d->y . ' ' . plural($d->y, 'год', 'года', 'лет');
    if ($d->m) $parts[] = $d->m . ' ' . plural($d->m, 'месяц', 'месяца', 'месяцев');
    if (!$parts) $parts[] = $d->days . ' ' . plural($d->days, 'день', 'дня', 'дней');
    return 'через ' . implode(' ', $parts);
}

/**
 * Предупреждения: сохранить можно, но только после подтверждения «Всё верно, сохранить».
 * Поле с 'warn_future' => N предупреждает, если дата дальше чем через N месяцев;
 * сущность может добавить свои проверки ключом 'warn' => 'имя_функции'.
 */
function collect_warnings(array $ent, array $data, ?int $id): array
{
    $w = [];
    foreach ($ent['fields'] as $name => $f) {
        if (!isset($f['warn_future']) || empty($data[$name])) continue;
        $ts = strtotime((string)$data[$name]);
        if ($ts !== false && $ts > strtotime('+' . (int)$f['warn_future'] . ' months')) {
            $w[] = "Поле «{$f[0]}»: дата " . humanize_ahead((string)$data[$name]) . ' — это очень далеко вперёд. Проверьте, нет ли опечатки в годе.';
        }
    }
    if (!empty($ent['warn'])) $w = array_merge($w, ($ent['warn'])($data, $id));
    return $w;
}


function render_locked(array $f, $value): void
{
    $text = '—';
    if ($value !== null && $value !== '') {
        $text = (string)$value;
        if (isset($f['lookup'])) {
            foreach (lookup_options($f['lookup']) as $o) {
                if ((string)$o['id'] === (string)$value) { $text = $o['label']; break; }
            }
        }
    }
    echo '<div class="field"><label>' . e($f[0]) . '</label><div class="field-static">' . e($text) . '</div>';
    echo '<div class="hint">Изменить нельзя' . (isset($f['lock_hint']) ? ': ' . e($f['lock_hint']) : '') . '.</div></div>';
}

/**
 * «Принял платёж» (сущность с 'auto_cashier' => true): выбирать некого — бухгалтер один.
 * Оплата на сайте (способ «Онлайн…») принимается без сотрудника; все остальные платежи записываются на бухгалтера.
 */
function cashier_for_save(?array $current, array $data): ?int
{
    if (str_starts_with((string)($data['payment_method'] ?? ''), 'Онлайн') && empty($current['id_employee'])) return null;
    $a = studio_accountant();
    return $a ? (int)$a['id'] : null;
}

function render_cashier(?array $current, array $data): void
{
    if (str_starts_with((string)($data['payment_method'] ?? ''), 'Онлайн') && empty($current['id_employee'])) {
        $text = 'Оплата на сайте — без участия сотрудника';
    } else {
        $a = studio_accountant();
        $text = $a ? $a['fullname'] : 'бухгалтер студии';
    }
    echo '<div class="field"><label>Принял платёж</label><div class="field-static">' . e($text) . '</div>';
    echo '<div class="hint">Проставляется автоматически, выбирать не нужно.</div></div>';
}
