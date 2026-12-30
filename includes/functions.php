<?php
// Helpers shared by all features. SQL lives in each feature's queries.php.

/** A mistake the user can fix. Its message is shown on the page. */
class UserError extends RuntimeException {}

const WEEK_DAYS = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

/** Escape a value before printing it in HTML. */
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Read one trimmed text field from $_GET or $_POST. */
function field(array $source, string $name): string
{
    $value = $source[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function money($amount): string
{
    return 'Tk ' . number_format((float)$amount, 2);
}

function show_date(?string $date): string
{
    return $date ? date('j M Y', strtotime($date)) : '-';
}

function show_time(string $time): string
{
    return date('g:i A', strtotime($time));
}

/** Print a small coloured status label. */
function status_badge(string $status): string
{
    $kinds = [
        'Active' => 'good', 'Valid' => 'good', 'Running' => 'good',
        'Blocked' => 'bad', 'Cancelled' => 'bad',
    ];
    return '<span class="badge ' . ($kinds[$status] ?? 'quiet') . '">' . h($status) . '</span>';
}

// ---------- Validation ----------

function require_text(string $value, string $label, int $max): string
{
    if ($value === '') {
        throw new UserError("$label is required.");
    }
    return optional_text($value, $label, $max);
}

function optional_text(string $value, string $label, int $max): ?string
{
    if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $max) {
        throw new UserError("$label can have at most $max characters.");
    }
    return $value === '' ? null : $value;
}

function require_date(string $value, string $label): string
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value || $value < '1900-01-01') {
        throw new UserError("$label must be a valid date.");
    }
    return $value;
}

function require_time(string $value, string $label): string
{
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value)) {
        throw new UserError("$label must be a valid time.");
    }
    return strlen($value) === 5 ? $value . ':00' : $value;
}

function require_amount(string $value, string $label, float $min, float $max): string
{
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $value) || (float)$value < $min || (float)$value > $max) {
        throw new UserError("$label must be a number from $min to $max with at most 2 decimals.");
    }
    return $value;
}

function require_whole_number(string $value, string $label, int $min, int $max): int
{
    if (!preg_match('/^\d{1,9}$/', $value) || (int)$value < $min || (int)$value > $max) {
        throw new UserError("$label must be a whole number from $min to $max.");
    }
    return (int)$value;
}

// ---------- Forms ----------

/** Hidden field that proves the form came from this site. */
function csrf_field(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

/**
 * Run a page's POST code. Returns the message to show if it failed.
 * On success the POST code calls done(), which ends the request.
 */
function handle_post(PDO $db, callable $action): string
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return '';
    }
    try {
        if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], field($_POST, 'csrf'))) {
            throw new UserError('This form has expired. Reload the page and try again.');
        }
        $action(field($_POST, 'action'));
        return 'Nothing was changed because the action was not recognised.';
    } catch (UserError $e) {
        $message = $e->getMessage();
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $code = (int)($e->errorInfo[1] ?? 0);
        if ($code === 1062) {
            $message = 'Not saved: a record with the same unique value already exists.';
        } elseif ($code === 1451) {
            $message = 'Not deleted: other records still use this one.';
        } elseif ($code === 1452) {
            $message = 'Not saved: a linked record no longer exists. Reload the page and try again.';
        } else {
            $message = 'The database could not complete this action. Nothing was changed.';
        }
    }
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    return $message;
}

/** Show a success message on the next page and go there. */
function done(string $message, string $location): void
{
    $_SESSION['message'] = $message;
    header('Location: ' . $location);
    exit;
}

/** Print <option> tags. $options is value => label. */
function options(array $options, $selected): string
{
    $html = '';
    foreach ($options as $value => $label) {
        $html .= '<option value="' . h($value) . '"' . ((string)$value === (string)$selected ? ' selected' : '') . '>' . h($label) . '</option>';
    }
    return $html;
}

/** A delete button that asks for confirmation using only HTML. */
function delete_button(array $hidden, string $question, string $action = 'delete', string $label = 'Delete', string $confirm = 'Yes, delete'): string
{
    $html = '<details class="confirm"><summary>' . h($label) . '</summary><form method="post"><p>' . h($question) . '</p>'
        . csrf_field() . '<input type="hidden" name="action" value="' . h($action) . '">';
    foreach ($hidden as $name => $value) {
        $html .= '<input type="hidden" name="' . h($name) . '" value="' . h($value) . '">';
    }
    return $html . '<button class="danger">' . h($confirm) . '</button></form></details>';
}

/** Stop with a "not found" page. */
function not_found(string $message): void
{
    global $base, $db;
    http_response_code(404);
    $title = 'Not found';
    $error = $message;
    require __DIR__ . '/header.php';
    require __DIR__ . '/footer.php';
    exit;
}
