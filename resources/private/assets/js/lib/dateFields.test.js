// Tests for dateFields.js: run with "npm run test:app"

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { formatDateField, parseDateField, datePattern, formatTimeField, parseTimeField } from './dateFields.js';

test('formatDateField: all four preferences', () => {
  assert.equal(formatDateField('2026-11-07', 'ymd'), '2026-11-07');
  assert.equal(formatDateField('2026-11-07', 'dmy'), '07/11/2026');
  assert.equal(formatDateField('2026-11-07', 'dmy_dot'), '07.11.2026');
  assert.equal(formatDateField('2026-11-07', 'mdy'), '11/07/2026');
  assert.equal(formatDateField('', 'dmy'), '');
  // Unknown preference: ISO
  assert.equal(formatDateField('2026-11-07', 'xyz'), '2026-11-07');
});

test('parseDateField: order of the preference, any separator', () => {
  assert.equal(parseDateField('07.11.2026', 'dmy_dot'), '2026-11-07');
  assert.equal(parseDateField('7.11.2026', 'dmy_dot'), '2026-11-07');
  assert.equal(parseDateField('7/11/26', 'dmy'), '2026-11-07');
  assert.equal(parseDateField('11/07/2026', 'mdy'), '2026-11-07');
  assert.equal(parseDateField('2026-11-07', 'ymd'), '2026-11-07');
  assert.equal(parseDateField(' 07-11-2026 ', 'dmy'), '2026-11-07');
});

test('parseDateField: invalid input', () => {
  assert.equal(parseDateField('', 'dmy'), null);
  assert.equal(parseDateField('31.02.2026', 'dmy_dot'), null);
  assert.equal(parseDateField('13/13/2026', 'mdy'), null);
  assert.equal(parseDateField('07.11', 'dmy_dot'), null);
  assert.equal(parseDateField('07.11.202', 'dmy_dot'), null);
  assert.equal(parseDateField('a.11.2026', 'dmy_dot'), null);
  // Leap day
  assert.equal(parseDateField('29.02.2028', 'dmy_dot'), '2028-02-29');
  assert.equal(parseDateField('29.02.2026', 'dmy_dot'), null);
});

test('datePattern', () => {
  assert.equal(datePattern('dmy_dot'), 'dd.mm.yyyy');
  assert.equal(datePattern('mdy'), 'mm/dd/yyyy');
  assert.equal(datePattern('ymd'), 'yyyy-mm-dd');
});

test('formatTimeField: 24 and 12 hours like the old timepicker', () => {
  assert.equal(formatTimeField('14:05', '24'), '14:05');
  assert.equal(formatTimeField('09:30', 24), '09:30');
  assert.equal(formatTimeField('14:05', '12'), '2:05 PM');
  assert.equal(formatTimeField('00:15', '12'), '12:15 AM');
  assert.equal(formatTimeField('12:00', '12'), '12:00 PM');
  assert.equal(formatTimeField('', '12'), '');
});

test('parseTimeField: typed times in both formats', () => {
  assert.equal(parseTimeField('14:05'), '14:05');
  assert.equal(parseTimeField('14.05'), '14:05');
  assert.equal(parseTimeField('1405'), '14:05');
  assert.equal(parseTimeField('9'), '09:00');
  assert.equal(parseTimeField('9:30'), '09:30');
  assert.equal(parseTimeField('2:05 PM'), '14:05');
  assert.equal(parseTimeField('2pm'), '14:00');
  assert.equal(parseTimeField('2 p.m.'), '14:00');
  assert.equal(parseTimeField('12 am'), '00:00');
  assert.equal(parseTimeField('12:30 pm'), '12:30');
});

test('parseTimeField: invalid input', () => {
  assert.equal(parseTimeField(''), null);
  assert.equal(parseTimeField('24:00'), null);
  assert.equal(parseTimeField('14:60'), null);
  assert.equal(parseTimeField('13 pm'), null);
  assert.equal(parseTimeField('0 am'), null);
  assert.equal(parseTimeField('noon'), null);
});
