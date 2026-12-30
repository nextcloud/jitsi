/**
 * Parse Nextcloud OCP.AppConfig.getValue() responses across versions:
 * Nextcloud 34/35 return JSON objects, whereas older versions return XML Documents.
 *
 * @param {object|Document|null} result Raw response from OCP.AppConfig.getValue
 * @param {string} [defaultValue] Fallback value when stored setting is empty or null
 * @return {string} Parsed setting value or defaultValue
 */
export function parseAppConfigResponse(result, defaultValue = '') {
	if (!result || typeof result !== 'object') {
		throw new Error('Invalid app configuration response')
	}

	// Legacy XML Document path
	if (typeof result.querySelector === 'function') {
		const statusEl = result.querySelector('status')
		if (!statusEl || statusEl.textContent !== 'ok') {
			throw new Error('Failed app configuration request')
		}
		const dataEl = result.querySelector('data')
		const text = dataEl && dataEl.firstElementChild ? dataEl.firstElementChild.textContent : ''
		return text === '' || text === null || text === undefined ? defaultValue : text
	}

	// Modern JSON response path (Nextcloud 34/35)
	if (typeof result.status === 'string' && result.status !== 'ok') {
		throw new Error('Failed app configuration request')
	}
	if (result.data === undefined || result.data === null || result.data === '') {
		return defaultValue
	}
	if (typeof result.data === 'object') {
		throw new Error('Invalid app configuration data payload')
	}
	return String(result.data)
}
