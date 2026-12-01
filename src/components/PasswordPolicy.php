<?php

namespace portalium\user\components;

use portalium\user\Module;
use Yii;
use yii\validators\Validator;

/**
 * The password rule for every form that sets a password (signup, reset, profile, admin user form), pentest
 * 2026-11-12 finding 06: "123456" was accepted.
 *
 * At least MIN_LENGTH characters (setting user::password_min_length may raise it), at most MAX_LENGTH, and not an
 * easily guessed one: a well-known password, one repeated character or keyboard/number run, or the person's own
 * username or email name. Usage in a model: `['password', PasswordPolicy::class]`; set `userAttributes` to the
 * attributes (or callables) that hold the person's username and email when the form has them.
 */
class PasswordPolicy extends Validator
{
    public const MIN_LENGTH = 12;
    public const MAX_LENGTH = 128;
    public const SETTING_MIN_LENGTH = 'user::password_min_length';

    /** Well-known passwords long enough to pass the length check. Compared lowercased. */
    public const COMMON = [
        'password1234', 'password12345', 'password123456', 'passw0rd1234', 'qwertyuiopas', 'qwerty123456',
        'qwerty1234567', '1q2w3e4r5t6y', '1qaz2wsx3edc', 'q1w2e3r4t5y6', 'asdfghjkl123', 'zxcvbnm12345',
        'iloveyou1234', 'welcome12345', 'admin1234567', 'administrator', 'letmein12345', 'changeme1234',
        'abcdefghijkl', 'abc123456789', 'novavision123', 'novavision1234', 'suite1234567', 'sifre1234567',
        'parola123456', 'superman1234', 'football1234', 'baseball1234', 'princess1234', 'sunshine1234',
    ];

    /** @var string[] attributes of the model holding the person's username / email (optional) */
    public $userAttributes = ['username', 'email'];

    public $skipOnEmpty = true;

    public static function minLength(): int
    {
        try {
            $value = (int) Yii::$app->setting->getValue(self::SETTING_MIN_LENGTH);
        } catch (\Throwable $e) {
            $value = 0;
        }

        return max(self::MIN_LENGTH, $value);
    }

    public function validateAttribute($model, $attribute)
    {
        $personal = [];
        foreach ((array) $this->userAttributes as $name) {
            if ($model->canGetProperty($name) || isset($model->$name)) {
                $personal[] = (string) $model->$name;
            }
        }
        $error = self::check((string) $model->$attribute, $personal);
        if ($error !== null) {
            $this->addError($model, $attribute, $error);
        }
    }

    /**
     * @param string[] $personal username, email and the like
     * @return string|null the reason the password is refused, or null
     */
    public static function check(string $password, array $personal = []): ?string
    {
        $length = mb_strlen($password);
        $min = self::minLength();
        if ($length < $min) {
            return Module::t('Password must be at least {min} characters.', ['min' => $min]);
        }
        if ($length > self::MAX_LENGTH) {
            return Module::t('Password must be at most {max} characters.', ['max' => self::MAX_LENGTH]);
        }
        $lower = mb_strtolower($password);
        if (in_array($lower, self::COMMON, true) || self::isRun($lower) || count(array_unique(mb_str_split($lower))) < 4) {
            return Module::t('This password is too easy to guess. Use a longer phrase or mix different words.');
        }
        foreach ($personal as $value) {
            $value = mb_strtolower(trim((string) $value));
            $name = strstr($value, '@', true) ?: $value;
            if (mb_strlen($name) >= 4 && mb_strpos($lower, $name) !== false) {
                return Module::t('The password must not contain your username or email address.');
            }
        }

        return null;
    }

    /** A password that is one repeated block ("abcabcabcabc") or a straight run of a keyboard row or digits. */
    private static function isRun(string $password): bool
    {
        if (preg_match('/^(.{1,4})\1+$/u', $password)) {
            return true;
        }
        foreach (['01234567890123456789', '98765432109876543210', 'abcdefghijklmnopqrstuvwxyz', 'qwertyuiopasdfghjklzxcvbnm'] as $run) {
            if (strpos($run, $password) !== false) {
                return true;
            }
        }

        return false;
    }
}
