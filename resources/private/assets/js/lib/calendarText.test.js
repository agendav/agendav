// Tests for calendarText.js: run with "npm run test:app"

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { toLocale, formatTime, formatDate, formatEventDates, eventTooltip, textColorFor, wallString, weekNumber } from './calendarText.js';

// Wall clock dates, like vkurko/calendar passes them
const at = (y, m, d, h = 0, min = 0) => new Date(y, m - 1, d, h, min);
const EN = { locale: 'en', timeFormat: '24' };

test('toLocale', () => {
  assert.equal(toLocale('de_DE'), 'de-DE');
  assert.equal(toLocale('en'), 'en');
  assert.equal(toLocale(undefined), 'en');
});

test('formatTime: 24 and 12 hour formats like the old Moment.js formats', () => {
  assert.equal(formatTime(at(2026, 11, 25, 14, 5), '24'), '14:05');
  assert.equal(formatTime(at(2026, 11, 25, 9, 0), '24'), '09:00');
  assert.equal(formatTime(at(2026, 11, 25, 14, 30), '12'), '02:30 PM');
  assert.equal(formatTime(at(2026, 11, 25, 0, 15), '12'), '12:15 AM');
  assert.equal(formatTime(at(2026, 11, 25, 12, 0), '12'), '12:00 PM');
});

test('formatDate: long date in the language, like Moment.js "LL"', () => {
  assert.equal(formatDate(at(2026, 11, 25), 'en'), 'November 25, 2026');
  assert.equal(formatDate(at(2026, 11, 25), 'de-DE'), '25. November 2026');
  assert.equal(formatDate(at(2026, 11, 25), 'es-ES'), '25 de noviembre de 2026');
});

test('formatEventDates', () => {
  // All-day: exclusive end
  assert.equal(formatEventDates({ start: at(2026, 11, 24), end: at(2026, 11, 25), allDay: true }, EN), 'November 24, 2026');
  assert.equal(formatEventDates({ start: at(2026, 11, 24), end: at(2026, 11, 27), allDay: true }, EN), 'November 24, 2026 - November 26, 2026');
  assert.equal(formatEventDates({ start: at(2026, 11, 24), end: null, allDay: true }, EN), 'November 24, 2026');
  // Timed, same day and over midnight
  assert.equal(formatEventDates({ start: at(2026, 11, 25, 14), end: at(2026, 11, 25, 15), allDay: false }, EN), 'November 25, 2026 14:00 - 15:00');
  assert.equal(formatEventDates({ start: at(2026, 11, 25, 22), end: at(2026, 11, 26, 1), allDay: false }, EN), 'November 25, 2026 22:00 - November 26, 2026 01:00');
  // No duration: only the start
  assert.equal(formatEventDates({ start: at(2026, 11, 25, 14), end: at(2026, 11, 25, 14), allDay: false }, EN), 'November 25, 2026 14:00');
  assert.equal(formatEventDates({ start: at(2026, 11, 25, 14), end: null, allDay: false }, EN), 'November 25, 2026 14:00');
  // 12 hour format and other languages
  assert.equal(formatEventDates({ start: at(2026, 11, 25, 14), end: at(2026, 11, 25, 15), allDay: false }, { locale: 'de-DE', timeFormat: '12' }),
    '25. November 2026 02:00 PM - 03:00 PM');
});

test('eventTooltip', () => {
  assert.equal(eventTooltip({ title: 'Meeting', start: at(2026, 11, 25, 14), end: at(2026, 11, 25, 15), allDay: false }, '24'), '14:00 - 15:00 Meeting');
  assert.equal(eventTooltip({ title: 'Meeting', start: at(2026, 11, 25, 14), end: null, allDay: false }, '24'), '14:00 Meeting');
  assert.equal(eventTooltip({ title: 'Holiday', start: at(2026, 11, 25), end: at(2026, 11, 26), allDay: true }, '24'), 'Holiday');
});

test('textColorFor: black or white by the higher contrast', () => {
  assert.equal(textColorFor('#000000'), '#ffffff');
  assert.equal(textColorFor('#ffffff'), '#000000');
  assert.equal(textColorFor('#FFF9C4'), '#000000');
  // Dark colors keep white text
  assert.equal(textColorFor('#3F51B5'), '#ffffff');
  assert.equal(textColorFor('#9C27B0'), '#ffffff');
  // Medium and light colors get black text (white was 1.8:1 on this green)
  assert.equal(textColorFor('#84D67D'), '#000000');
  assert.equal(textColorFor('#EB7C74'), '#000000');
  assert.equal(textColorFor('#3a89c9'), '#000000');
  // With alpha channel: only the color counts
  assert.equal(textColorFor('#3F51B5ff'), '#ffffff');
});

test('wallString', () => {
  assert.equal(wallString(at(2026, 11, 25, 9, 30), false), '2026-11-25T09:30:00');
  assert.equal(wallString(at(2026, 11, 25), true), '2026-11-25');
});

test('weekNumber: ISO, Western if the week starts on Sunday', () => {
  assert.equal(weekNumber(at(2026, 11, 23), 1), 'W48');
  assert.equal(weekNumber(at(2026, 11, 29), 1), 'W48');
  // 1 Jan 2027 is a Friday: still week 53 of 2026 (ISO)
  assert.equal(weekNumber(at(2026, 12, 28), 1), 'W53');
  assert.equal(weekNumber(at(2027, 1, 1), 1), 'W53');
  assert.equal(weekNumber(at(2027, 1, 4), 1), 'W01');
  // Western: the week with 1 January is week 1
  assert.equal(weekNumber(at(2026, 11, 22), 0), 'W48');
  assert.equal(weekNumber(at(2026, 12, 27), 0), 'W01');
});
