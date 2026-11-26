var AgenDAVDateAndTime = AgenDAVDateAndTime || {};

// Time formats for fullcalendar axis and time
AgenDAVDateAndTime.fullCalendarFormat = {
    '24': 'H:mm',
    '12': 'h(:mm)a'
};

// Time and date moment.js formats
AgenDAVDateAndTime.momentFormat = {
    '24': 'HH:mm',
    '12': 'hh:mm A',
    'ymd': 'YYYY-MM-DD',
    'dmy': 'DD/MM/YYYY',
    'dmy_dot': 'DD.MM.YYYY',
    'mdy': 'MM/DD/YYYY',
};

// Datepicker  formats
AgenDAVDateAndTime.datepickerFormat = {
    'ymd': 'yy-mm-dd',
    'dmy': 'dd/mm/yy',
    'dmy_dot': 'dd.mm.yy',
    'mdy': 'mm/dd/yy',
};

/*
 * Extracts the time from a Date object, and returns it as an string
 */
AgenDAVDateAndTime.extractTime = function extractTime(dateobj) {
    return moment(dateobj).format(AgenDAVDateAndTime.momentFormat[AgenDAVUserPrefs.time_format]);
};

/**
 * Parses a set of start and end moment objects and returns them formatted
 */
AgenDAVDateAndTime.formatEventDates = function formatEventDates(event_data) {
    var result = '';
    var start = moment(event_data.start);
    var end = moment(event_data.end);

    // After dropping/resizing an event, the 'end' property gets a null
    // value, usually on all day events if the event duration is just 1 day
    if (!event_data.end && event_data.allDay === true) {
        end = moment(event_data.start).add(1, 'days');
    }

    // Zero-duration timed event (start == end): FullCalendar sets end to
    // null, so just show the start
    if (!event_data.end && event_data.allDay !== true) {
        return start.format('LL') + " " + this.extractTime(start);
    }

    if (event_data.allDay === true) {
        end.subtract(1, 'days');
        result = start.format('LL');
        if (!start.isSame(end, 'day')) {
            result += " - " + end.format('LL');
        }

        return result;
    }

    result = start.format('LL') + " " + this.extractTime(start);

    var end_string = end.format('LL') + " " + this.extractTime(end);
    if (start.isSame(end, 'day')) {
        end_string = this.extractTime(end); // Just show the time
    }
    result += " - " + end_string;

    return result;
};


