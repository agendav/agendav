// Tests for datetime.js: run with "npm run test:app".
//
// Most cases compare the new functions with moment-timezone, which the old
// frontend used for the same job. moment and moment-timezone stay development
// dependencies only for these comparisons; nothing loads them in the browser.

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { zonedToUtc, allDayToUtc, zonedParts, addMinutes, minutesBetween } from './datetime.js';

const require = createRequire(import.meta.url);
const moment = require('moment-timezone');

// Zones with daylight saving time on both hemispheres, 30 minute DST,
// odd offsets, the date line and no DST at all
const ZONES = [
  'Europe/Berlin', 'Europe/London', 'America/New_York', 'America/Sao_Paulo',
  'Australia/Sydney', 'Australia/Lord_Howe', 'Asia/Kathmandu', 'Asia/Kolkata',
  'Pacific/Chatham', 'Pacific/Apia', 'Pacific/Kiritimati', 'UTC',
];

test('fixed cases', () => {
  assert.equal(zonedToUtc('2026-11-25', '14:00', 'Europe/Berlin'), '2026-11-25T13:00:00.000Z');
  assert.equal(zonedToUtc('2026-07-01', '14:00', 'Europe/Berlin'), '2026-07-01T12:00:00.000Z');
  assert.equal(zonedToUtc('2026-11-25', '00:30', 'Europe/Berlin'), '2026-11-24T23:30:00.000Z');
  assert.equal(zonedToUtc('2026-11-25', '10:00', 'Asia/Kathmandu'), '2026-11-25T04:15:00.000Z');
  // Skipped hour when DST starts in Berlin (29 March 2026, 02:00 -> 03:00): 02:30 becomes 03:30
  assert.equal(zonedToUtc('2026-03-29', '02:30', 'Europe/Berlin'), '2026-03-29T01:30:00.000Z');
  // Hour that exists twice when DST ends (25 October 2026): the first 02:30
  assert.equal(zonedToUtc('2026-10-25', '02:30', 'Europe/Berlin'), '2026-10-25T00:30:00.000Z');

  assert.equal(allDayToUtc('2026-11-25'), '2026-11-25T00:00:00.000Z');

  assert.deepEqual(zonedParts('2026-11-25T13:00:00.000Z', 'Europe/Berlin'), { date: '2026-11-25', time: '14:00' });
  assert.deepEqual(zonedParts('2026-11-25T14:00:00+01:00', 'America/New_York'), { date: '2026-11-25', time: '08:00' });
  assert.deepEqual(zonedParts('2026-11-25T23:30:00Z', 'Europe/Berlin'), { date: '2026-11-26', time: '00:30' });
  assert.deepEqual(zonedParts('2026-11-25T10:00:00', 'Asia/Tokyo'), { date: '2026-11-25', time: '10:00' });
  assert.deepEqual(zonedParts('2026-11-25', 'Asia/Tokyo'), { date: '2026-11-25', time: '00:00' });

  // 60 minutes across the DST start in Berlin: 01:30 + 60 min = 03:30
  assert.deepEqual(addMinutes('2026-03-29', '01:30', 60, 'Europe/Berlin'), { date: '2026-03-29', time: '03:30' });
  assert.deepEqual(addMinutes('2026-11-25', '23:30', 60, 'Europe/Berlin'), { date: '2026-11-26', time: '00:30' });
  // The day of the DST start in Berlin has 23 hours
  assert.equal(minutesBetween('2026-03-29', '00:00', '2026-03-30', '00:00', 'Europe/Berlin'), 23 * 60);
  assert.equal(minutesBetween('2026-11-25', '15:00', '2026-11-25', '14:00', 'Europe/Berlin'), 60);
});

/**
 * Wall clock times every 15 minutes for 6 hours around every offset switch of
 * the zone in 2026, plus noon on the 1st of every month
 */
function sampleTimes(zone) {
  const result = [];
  const info = moment.tz.zone(zone);
  const start = Date.UTC(2026, 0, 1);
  const end = Date.UTC(2027, 0, 1);
  for (const until of info.untils.filter((u) => u > start && u < end)) {
    for (let step = -12; step <= 12; step++) {
      const wall = moment.tz(until + step * 15 * 60 * 1000, zone);
      result.push([wall.format('YYYY-MM-DD'), wall.format('HH:mm')]);
      // The skipped hour itself does not exist as a moment, test it explicitly
      result.push([wall.format('YYYY-MM-DD'), moment.utc(until).add(step * 15 + 60, 'minutes').tz(zone).format('HH:mm')]);
    }
  }
  for (let month = 0; month < 12; month++) {
    result.push([`2026-${String(month + 1).padStart(2, '0')}-01`, '12:00']);
  }
  // Every full hour on the transition dates, also hours that are skipped
  for (const until of info.untils.filter((u) => u > start && u < end)) {
    const day = moment.tz(until, zone).format('YYYY-MM-DD');
    for (let hour = 0; hour < 24; hour++) {
      for (const minute of ['00', '30']) {
        result.push([day, `${String(hour).padStart(2, '0')}:${minute}`]);
      }
    }
  }
  return result;
}

for (const zone of ZONES) {
  test(`zonedToUtc and zonedParts match moment-timezone: ${zone}`, () => {
    for (const [date, time] of sampleTimes(zone)) {
      const expected = moment.tz(`${date}T${time}:00.000`, zone).toISOString();
      assert.equal(zonedToUtc(date, time, zone), expected, `${date} ${time}`);

      const iso = expected;
      const wall = moment.tz(iso, zone);
      assert.deepEqual(zonedParts(iso, zone), { date: wall.format('YYYY-MM-DD'), time: wall.format('HH:mm') }, iso);
    }
  });

  test(`addMinutes and minutesBetween match moment-timezone: ${zone}`, () => {
    for (const [date, time] of sampleTimes(zone)) {
      for (const minutes of [30, 60, 90, 24 * 60]) {
        const expected = moment.tz(`${date}T${time}:00.000`, zone).add(minutes, 'minutes');
        assert.deepEqual(
          addMinutes(date, time, minutes, zone),
          { date: expected.format('YYYY-MM-DD'), time: expected.format('HH:mm') },
          `${date} ${time} + ${minutes}`
        );

        // Like calculate_event_duration(): both ends come from wall clock
        // times in the form, so a time that exists twice is the first one
        const endWall = moment.tz(`${date}T${time}:00.000`, zone).add(minutes, 'minutes');
        const endDate = endWall.format('YYYY-MM-DD');
        const endTime = endWall.format('HH:mm');
        const startFromWall = moment.tz(`${date}T${time}:00.000`, zone);
        const endFromWall = moment.tz(`${endDate}T${endTime}:00.000`, zone);
        assert.equal(
          minutesBetween(date, time, endDate, endTime, zone),
          Math.abs(endFromWall.diff(startFromWall, 'minutes')),
          `${date} ${time} to ${endDate} ${endTime}`
        );
      }
    }
  });
}
