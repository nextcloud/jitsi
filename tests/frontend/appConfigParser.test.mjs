import { describe, it } from 'node:test'
import assert from 'node:assert/strict'
import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import { parseAppConfigResponse } from '../../src/utils/appConfigParser.js'

const __dirname = path.dirname(fileURLToPath(import.meta.url))
const adminVuePath = path.resolve(__dirname, '../../src/Admin.vue')
const distConfigPath = path.resolve(__dirname, '../test-config.dist.json')
const localConfigPath = path.resolve(__dirname, '../test-config.local.json')

function loadTestConfig() {
	const config = JSON.parse(fs.readFileSync(distConfigPath, 'utf8'))
	if (fs.existsSync(localConfigPath)) {
		Object.assign(config, JSON.parse(fs.readFileSync(localConfigPath, 'utf8')))
	}
	if (process.env.JITSI_TEST_SERVER_URL?.trim()) {
		config.jitsiServerUrl = process.env.JITSI_TEST_SERVER_URL.trim()
	}
	return config
}

const testConfig = loadTestConfig()

function makeXmlDocument(statusText, valueText, hasDataChild = true) {
	return {
		querySelector(selector) {
			if (selector === 'status') {
				return statusText === null ? null : { textContent: statusText }
			}
			if (selector === 'data') {
				if (!hasDataChild) {
					return { firstElementChild: null }
				}
				return {
					firstElementChild: valueText === null ? null : { textContent: valueText },
				}
			}
			return null
		},
	}
}

describe('parseAppConfigResponse', () => {
	const jsonCases = [
		{ name: 'returns non-empty string data', input: { data: testConfig.jitsiServerUrl }, def: '', expected: testConfig.jitsiServerUrl },
		{ name: 'falls back to default when data is empty string', input: { data: '' }, def: '1', expected: '1' },
		{ name: 'falls back to default when data is null', input: { data: null }, def: '1', expected: '1' },
		{ name: 'falls back to default when data is undefined', input: {}, def: 'fallback', expected: 'fallback' },
		{ name: 'converts non-string scalar data safely', input: { data: 0 }, def: '1', expected: '0' },
	]

	for (const tc of jsonCases) {
		it(`JSON: ${tc.name}`, () => {
			assert.equal(parseAppConfigResponse(tc.input, tc.def), tc.expected)
		})
	}

	const xmlCases = [
		{ name: 'returns XML element text when status=ok', input: makeXmlDocument('ok', testConfig.jitsiServerUrl), def: '', expected: testConfig.jitsiServerUrl },
		{ name: 'falls back to default when XML data element empty', input: makeXmlDocument('ok', ''), def: '1', expected: '1' },
		{ name: 'falls back to default when XML data has no child', input: makeXmlDocument('ok', null, false), def: '1', expected: '1' },
	]

	for (const tc of xmlCases) {
		it(`XML: ${tc.name}`, () => {
			assert.equal(parseAppConfigResponse(tc.input, tc.def), tc.expected)
		})
	}

	it('throws on XML non-ok status or invalid JSON failure payload', () => {
		assert.throws(() => parseAppConfigResponse(makeXmlDocument('error', 'x'), ''))
		assert.throws(() => parseAppConfigResponse({ status: 'error' }, ''))
		assert.throws(() => parseAppConfigResponse(null, ''))
	})
})

describe('Admin.vue errorMessage regression', () => {
	it('uses parseAppConfigResponse and assigns this.errorMessage on save errors', () => {
		const content = fs.readFileSync(adminVuePath, 'utf8')
		assert.match(content, /parseAppConfigResponse/)
		assert.doesNotMatch(content, /\bthis\.error\s*=/)
		assert.match(content, /\bthis\.errorMessage\s*=/)
	})
})
