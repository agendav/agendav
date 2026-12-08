// Tests for description.js: run with "npm run test:app"

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { cleanDescription, linkParts } from './description.js';

test('cleanDescription: removes leftovers of HTML descriptions', () => {
  assert.equal(cleanDescription('&nbsp;\n\n\n\n\nJoin here\n\n\n\n&nbsp;'), 'Join here');
  assert.equal(cleanDescription('Line 1   \n\n\n\nLine 2'), 'Line 1\n\nLine 2');
  assert.equal(cleanDescription('Line 1\r\n\r\n\r\nLine 2'), 'Line 1\n\nLine 2');
});

test('cleanDescription: keeps single empty lines and handles empty values', () => {
  assert.equal(cleanDescription('Line 1\n\nLine 2'), 'Line 1\n\nLine 2');
  assert.equal(cleanDescription(''), '');
  assert.equal(cleanDescription(undefined), '');
});

test('linkParts: splits text and links', () => {
  assert.deepEqual(linkParts('Join: https://example.com/meet?id=1 now'), [
    { text: 'Join: ' },
    { text: 'https://example.com/meet?id=1', url: 'https://example.com/meet?id=1' },
    { text: ' now' },
  ]);
});

test('linkParts: text without links stays one part', () => {
  assert.deepEqual(linkParts('No link here'), [{ text: 'No link here' }]);
  assert.deepEqual(linkParts(''), []);
});

test('linkParts: punctuation and angle brackets around a link are not part of it', () => {
  assert.deepEqual(linkParts('See https://example.com.'), [
    { text: 'See ' },
    { text: 'https://example.com', url: 'https://example.com' },
    { text: '.' },
  ]);
  assert.deepEqual(linkParts('<https://example.com/a>'), [
    { text: '<' },
    { text: 'https://example.com/a', url: 'https://example.com/a' },
    { text: '>' },
  ]);
});

test('linkParts: only http(s) links', () => {
  assert.deepEqual(linkParts('javascript:alert(1) data:text/html,x'), [{ text: 'javascript:alert(1) data:text/html,x' }]);
});
