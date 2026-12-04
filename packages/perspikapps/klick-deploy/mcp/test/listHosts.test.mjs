// The list-hosts GitHub Action (yq + jq) and the MCP server (js-yaml) parse
// deploy.yml separately: both must give the same answer for every case.
// Run: node --test mcp/test/ (needs js-yaml, plus yq v4 and jq on PATH).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { listHosts } from '../lib/deployConfig.mjs';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const fixture = resolve(root, 'tests/Fixtures/list-hosts/deploy.yml');
const cases = JSON.parse(readFileSync(resolve(root, 'tests/Fixtures/list-hosts/cases.json'), 'utf8'));
const script = resolve(root, 'actions/list-hosts/list-hosts.sh');

for (const { selector, labels, expected } of cases) {
    test(`selector "${selector}" labels "${labels}"`, () => {
        const labelList = labels.split(',');
        assert.deepEqual(listHosts({ deployFile: fixture, selector, labels: labelList }), expected, 'MCP listHosts()');

        const output = execFileSync(script, [fixture, selector, labels], { encoding: 'utf8' });
        assert.deepEqual(JSON.parse(output), expected, 'actions/list-hosts/list-hosts.sh');
    });
}

test('rejects the unsupported | operator', () => {
    assert.throws(() => listHosts({ deployFile: fixture, selector: 'env=a|env=b' }));
    assert.throws(() => execFileSync(script, [fixture, 'env=a|env=b'], { stdio: 'pipe' }));
});
