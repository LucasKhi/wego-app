export const PASSWORD_MIN_LENGTH = 8;

export const PASSWORD_RULES = [
    {
        key: 'minLength',
        label: 'Pelo menos 8 caracteres',
        test: (value) => value.length >= PASSWORD_MIN_LENGTH,
    },
    {
        key: 'uppercase',
        label: 'Pelo menos 1 letra maiúscula (A-Z)',
        test: (value) => /[A-Z]/.test(value),
    },
    {
        key: 'lowercase',
        label: 'Pelo menos 1 letra minúscula (a-z)',
        test: (value) => /[a-z]/.test(value),
    },
    {
        key: 'number',
        label: 'Pelo menos 1 número (0-9)',
        test: (value) => /[0-9]/.test(value),
    },
    {
        key: 'special',
        label: 'Pelo menos 1 caractere especial (ex.: !@#$%&*)',
        test: (value) => /[^A-Za-z0-9\s]/.test(value),
    },
];

/**
 * Avalia uma senha frente à política única de segurança do WeGo.
 *
 * @param {string} password
 */
export function evaluatePassword(password = '') {
    const value = typeof password === 'string' ? password : '';

    const checks = PASSWORD_RULES.map((rule) => ({
        key: rule.key,
        label: rule.label,
        passed: rule.test(value),
    }));

    const totalCount = checks.length;
    const passedCount = checks.filter((check) => check.passed).length;
    const isValid = passedCount === totalCount;
    const percentage = Math.round((passedCount / totalCount) * 100);

    let strength = 'empty';
    let strengthLabel = '';

    if (value.length > 0) {
        if (passedCount <= 2) {
            strength = 'weak';
            strengthLabel = 'Fraca';
        } else if (passedCount === 3) {
            strength = 'fair';
            strengthLabel = 'Regular';
        } else if (passedCount === 4) {
            strength = 'good';
            strengthLabel = 'Quase lá';
        } else {
            strength = 'strong';
            strengthLabel = 'Forte';
        }
    }

    return {
        isValid,
        passedCount,
        totalCount,
        percentage,
        strength,
        strengthLabel,
        checks,
        missing: checks.filter((check) => !check.passed).map((check) => check.label),
    };
}
