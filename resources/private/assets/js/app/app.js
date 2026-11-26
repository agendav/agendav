/*
 * Copyright (C) Jorge López Pérez <jorge@adobo.org>
 *
 *  This file is part of AgenDAV.
 *
 *  AgenDAV is free software: you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation, either version 3 of the License, or
 *  any later version.
 *
 *  AgenDAV is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with AgenDAV.  If not, see <http://www.gnu.org/licenses/>.
 */

// Useful names
var dustbase = {};

// Loaded from GET /config and GET /translations before the app starts
var AgenDAVConf;
var AgenDAVUserPrefs;
var translations;
var csrf_id = '_token';
var csrf_value;


$(document).ready(function() {
  load_config(init_app);
});

/**
 * Loads site config, user preferences and the CSRF token, then the
 * translations, then calls the given function.
 *
 * Translations are cached by the browser, the AgenDAV version in the URL
 * loads new ones after an update. Unknown languages fall back to English.
 */
var load_config = function load_config(callback) {
  var config_req = $.ajax({
    url: $('#calendar_view').data('config-url'),
    cache: false,
    dataType: 'json'
  });

  var translations_req = config_req.then(function(data) {
    AgenDAVConf = data.config;
    AgenDAVUserPrefs = data.preferences;
    csrf_value = data.csrf_token;

    return load_translations(AgenDAVUserPrefs.language).then(null, function(jqXHR) {
      if (jqXHR.status === 404) {
        return load_translations('en');
      }
      return $.Deferred().reject(jqXHR);
    });
  });

  translations_req.done(function(data) {
    translations = data;
    callback();
  });

  translations_req.fail(function(jqXHR) {
    // A 401 means the session expired, send the user to the login page
    if (jqXHR.status === 401) {
      window.location.reload();
      return;
    }
    // Translations are not loaded, so this message can not be translated
    $('#calendar_view').text('Could not load the configuration (HTTP ' + jqXHR.status + ').');
  });
};

var load_translations = function load_translations(language) {
  return $.ajax({
    url: AgenDAVConf.base_app_url + 'translations/' + encodeURIComponent(language),
    data: { v: AgenDAVConf.agendav_version },
    cache: true,
    dataType: 'json'
  });
};

var init_app = function init_app() {
  setTranslations(translations);

  // Dust.js i18n helper
  dust.helpers.i18n = function i18n(chunk, context, bodies, params) {
    var i18n_params = {};
    var i18n_name = params.name;
    var i18n_type = params.type;

    delete params.name;
    delete params.type;

    for (var key in params) {
      if (params.hasOwnProperty(key)) {
        var param_name = '%' + key;
        i18n_params[param_name] = dust.helpers.tap(params[key],
          chunk, context);
      }
    }
    return chunk.write(t(i18n_type, i18n_name, i18n_params));
  };

  set_default_datepicker_options();

  // Dust.js base context
  dustbase = dust.makeBase({
    default_calendar_color: AgenDAVConf.default_calendar_color,
    base_url: AgenDAVConf.base_url,
    base_app_url: AgenDAVConf.base_app_url,
    csrf_token_name: csrf_id,
    csrf_token_value: csrf_value,
    enable_calendar_sharing: AgenDAVConf.enable_calendar_sharing,
    calendar_read_only: AgenDAVConf.calendar_read_only,
    // Sorry for this!
    numbers1to31: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31],
  });


  // Keep session active
  keep_session_active();

  // Handle expired sessions
  handle_expired_session();

  // Preference name to Fullcalendar view name translation
  var fullcalendar_views = {
    'month': 'month',
    'week': 'agendaWeek',
    'day': 'agendaDay',
    'list': 'customizable_list'
  };

  // Kiosk mode: unattended wall screen without controls and interaction
  var kiosk_mode = AgenDAVConf.calendar_kiosk_mode === true;

  // Calendar controls, hidden in kiosk mode (title only)
  var calendar_header = {
    right:   'month,agendaWeek,agendaDay customizable_list',
    center: 'title',
    left:  'today prev,next'
  };
  if (kiosk_mode) {
    calendar_header = {
      right: '',
      center: 'title',
      left: ''
    };
  }

  // Enable full calendar
  $('#calendar_view').fullCalendar({
    selectable: AgenDAVConf.calendar_read_only !== true && !kiosk_mode,
    editable: AgenDAVConf.calendar_read_only !== true && !kiosk_mode,
    timezone: AgenDAVUserPrefs.timezone,
    firstDay: AgenDAVUserPrefs.weekstart,
    timeFormat: AgenDAVDateAndTime.fullCalendarFormat[AgenDAVUserPrefs.time_format],
    fixedWeekCount: false,
    weekNumbers: AgenDAVUserPrefs.show_week_nb,
    weekNumberCalculation: 'ISO',
    weekNumbersWithinDays: true,
    height: calendar_height(),
    windowResize: function(view) {
      var new_height = calendar_height();
      $(this).fullCalendar('option', 'height', new_height);
    },
    views: {
      customizable_list: {
        type: 'list',
        duration: { days: parseInt(AgenDAVUserPrefs.list_days) },
        listDayAltFormat: 'dddd'
      }
    },
    header: calendar_header,
    navLinks: false,

    defaultView: fullcalendar_views[AgenDAVUserPrefs.default_view],
    theme: false,
    slotLabelFormat: AgenDAVDateAndTime.fullCalendarFormat[AgenDAVUserPrefs.time_format],
    slotMinutes: 30,
    firstHour: 8,
    nowIndicator: AgenDAVUserPrefs.show_now_indicator,
    hiddenDays: AgenDAVUserPrefs.hide_weekends ? [0, 6] : [],
    minTime: AgenDAVUserPrefs.working_hours_start || '00:00:00',
    maxTime: AgenDAVUserPrefs.working_hours_end || '24:00:00',
    scrollTime: AgenDAVUserPrefs.working_hours_start || '06:00:00',

    // Default event durations. Used when dropping events
    defaultTimedEventDuration: '01:00:00',
    defaultAllDayEventDuration: { days: 1 },

    // Limit cell heignt
    eventLimit: true,

    allDayDefault: false,

    loading: function(bool) {
      loading(bool);
    },

    // Only day headers that can actually switch to day view (i.e. there
    // is more than one column) should look clickable, never in kiosk mode
    viewRender: function() {
      var headers = $('#calendar_view .fc-day-header[data-date]');
      headers.toggleClass('fc-clickable-day-header', headers.length > 1 && !kiosk_mode);
    },

    eventRender: event_render_callback,
    eventClick: kiosk_mode ? undefined : event_click_callback,

    // Add new event by dragging. Click also triggers this event,
    // if you define dayClick and select there is some kind of
    // collision between them.
    select: slots_drag_callback,


    // Use default select helper. Useful for creating events in agenda view
    selectHelper: false,

    eventResize: event_resize_callback,
    eventDrop: event_drop_callback
  });

  // Switch to day view when a week-column header is clicked - voids when
  // day view is already active or in kiosk mode
  $('#calendar_view').on('click', '.fc-day-header[data-date]', function(e) {
    if (kiosk_mode) {
      return;
    }
    if ($(this).siblings('.fc-day-header[data-date]').length === 0) {
      return;
    }
    e.preventDefault();
    var date = $(this).attr('data-date');
    $('#calendar_view').fullCalendar('changeView', 'agendaDay');
    $('#calendar_view').fullCalendar('gotoDate', date);
  });

  // Requests and dialogs of the new frontend (frontend-upgrade/lib/bridge.js)
  document.addEventListener('agendav:session-expired', session_expired);
  document.addEventListener('agendav:notify', function(e) {
    if (e.detail.type === 'success') {
      show_success(e.detail.title, e.detail.message);
    } else {
      show_error(e.detail.title, e.detail.message);
    }
  });
  document.addEventListener('agendav:calendars-changed', function() {
    update_calendar_list(false);
  });
  document.addEventListener('agendav:calendar-deleted', function(e) {
    // Just remove the deleted calendar
    $('.calendar_list li.available_calendar').each(function() {
      var thiscal = $(this).data();
      if (thiscal.calendar == e.detail.calendar) {
        $('#calendar_view').fullCalendar('removeEventSource', thiscal.eventsource);
        $(this).remove();
        return false; // stop looking for calendar
      }
    });
  });

  // Event saved (frontend-upgrade/components/EventDialog.svelte): reload the changed calendars
  document.addEventListener('agendav:events-changed', function(e) {
    for (var i = 0; i < e.detail.calendars.length; i++) {
      reload_event_source(e.detail.calendars[i]);
    }
  });

  // Event deleted (frontend-upgrade/components/EventDelete.svelte): remove it from the calendar
  document.addEventListener('agendav:event-deleted', function(e) {
    removeEvents(e.detail.id, e.detail.all, e.detail.etag);
  });

  // Actions of the event details popup (frontend-upgrade/components/EventDetails.svelte)


  // Refresh button and date picker, not shown in kiosk mode
  if (!kiosk_mode) {
    // Refresh link
    $('<button id="button-refresh" class="btn btn-default">' +
      '<i class="fa fa-refresh"></i> ' +
      t('labels', 'refresh') + '</button>')
      .appendTo('#calendar_view div.fc-right')
      .on('click', function() {
        update_calendar_list(true);
      })
      .before('<span class="fc-header-space">');

    // Date picker above calendar
    render_template('datepicker_button', {}, function(out) {
      $('#calendar_view .fc-center').append(out);
      $('#datepicker_fullcalendar') .datepicker({
        changeYear: true,
        closeText: t('labels', 'cancel'),
        onSelect: function(date, text) {
          var d = $('#datepicker_fullcalendar').datepicker('getDate');
          $('#calendar_view').fullCalendar('gotoDate', d);
        }
      })
      .prev()
        .on('click', function() {
          var current_date = $('#calendar_view').fullCalendar('getDate').toDate();
          $('#datepicker_fullcalendar').datepicker('setDate', current_date);
          $('#datepicker_fullcalendar').datepicker('show');
        });
    });
  }

  $('#calendar_view').fullCalendar('renderEvent',
    {
      title: 'Little portal',
      start: '1985-02-15T00:00:00Z',
      end: '1985-02-15T23:59:59Z',
      allDay: true,
      editable: false,
      color: '#E78AEF'
    },
    true);


  /*************************************************************
  * Calendar list events
  *************************************************************/

  // Editing a calendar
  $('div.calendar_list').on('click', 'i.cfg', function(e) {
    e.stopPropagation();
    var data = $(this).parent().data();

    // Modify dialog (frontend-upgrade/components/CalendarModifyDialog.svelte)
    document.dispatchEvent(new CustomEvent('agendav:show-calendar-modify', {
      detail: {
        calendar: data.calendar,
        url: data.url,
        displayname: data.displayname,
        color: data.color,
        owner: data.owner,
        is_owned: data.is_owned,
        is_shared: data.is_shared,
        is_subscribed: data.is_subscribed,
        writable: data.writable,
        shares: data.shares
      }
    }));
  })
  .on('click', 'li.available_calendar', function(e) {
    // Make calendar hidden
    toggle_calendar($(this));
  });

  // First time load: create calendar list
  update_calendar_list(true);

  $('#sidebar').on('click', '#toggle_all_shared_calendars', function(e) {
    var shared_cals = $('#shared_calendar_list').find('ul').children();
    if ($(this).hasClass('hide_all')) {
      $.map(shared_cals, function(e, i) {
        hide_calendar($(e));
      });
      $(this)
        .removeClass('hide_all')
        .addClass('show_all')
        .find('i')
          .removeClass('fa-eye-slash')
          .addClass('fa-eye');
    } else {
      $.map(shared_cals, function(e, i) {
        show_calendar($(e));
      });
      $(this)
        .removeClass('show_all')
        .addClass('hide_all')
        .find('i')
          .removeClass('fa-eye')
          .addClass('fa-eye-slash');
    }
  });

  /*************************************************************
  * End of calendar list events
  *************************************************************/

  /*************************************************************
  * Shortcuts
  *************************************************************/

  $('#shortcut_add_event')
    .on('click', function() {
      var start = $('#calendar_view').fullCalendar('getDate');

      // Unselect every single day/slot
      $('#calendar_view').fullCalendar('unselect');

      // Event dialog (frontend-upgrade/components/EventDialog.svelte)
      document.dispatchEvent(new CustomEvent('agendav:show-event-create', {
        detail: { start: start.format('YYYY-MM-DD'), allDay: false, view: 'month' }
      }));
    });

    // Printing
    setup_print_tweaks();

    // Auto-refresh calendar, skipped when a dialog is open or a load is in progress
    var AUTO_REFRESH_INTERVAL = 5 * 60 * 1000;
    setInterval(function() {
      if ($('.ui-dialog:visible').length > 0) {
        return;
      }
      if ($('#loading').is(':visible')) {
        return;
      }
      update_calendar_list(false);
    }, AUTO_REFRESH_INTERVAL);

    // Kiosk mode: reload the whole page every night at 00:05, so the
    // visible date range moves forward
    if (kiosk_mode) {
      var now = new Date();
      var next_reload = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1, 0, 5, 0);
      setTimeout(function() {
        window.location.reload();
      }, next_reload - now);
    }

};


/**
 * Used to calculate calendar view height
 */
var calendar_height = function calendar_height() {
  var offset = $('#calendar_view').offset();
  return $(window).height() - Math.ceil(offset.top) - 30;
};

/**
 * Used to show error messages
 */

var show_error = function show_error(title, message) {
  // Hide loading indicator
  loading(false);

  $('#popup').freeow(title, message,
    {
      classes: ['popup_error'],
      autoHide: true,
      showStyle: {
        opacity: 1,
        left: 0
      },
      hideStyle: {
        opacity: 0,
        left: '400px'
      }
    });
};

/**
 * Used to show success messages
 */


var show_success = function show_success(title, message) {
  $('#popup').freeow(title, message,
    {
      classes: ['popup_success'],
      autoHide: true,
      autoHideDelay: 2000,
      showStyle: {
        opacity: 1,
        left: 0
      },
      hideStyle: {
        opacity: 0,
        left: '400px'
      }
    });
};

/**
 * Sends a form via AJAX.
 *
 * Parameters:
 *
 *  form_object: form element object. Used to get the action URL and to perform
 *               checks on required fields
 *  data: data to be sent
 *  success: success callback
 *  exception: exception callback
 *  error: error callback
 *
 */
var send_form = function send_form(params) {
  var url;

  var formObj = params.form_object;
  var data = params.data;
  var successFunc = params.success || function() {};
  var exceptionFunc = params.exception || function() {};
  var errorFunc = params.error || function(message) {
      show_error(t('messages', 'error_oops'), message);
  };

  if (formObj instanceof jQuery) {
    url = $(formObj).attr('action');
    if (!check_required_fields(formObj)) {
      loading(false);
      show_error(t('messages', 'error_empty_fields'), '');
      return;
    }
  } else {
    url = formObj.url;
    data = formObj.data;
  }

  // Mask body
  loading(true);

  var sendform_ajax_req = $.ajax({
    url: url,
    cache: false,
    type: 'POST',
    data: data,
    dataType: 'json'
  });

  sendform_ajax_req.then(function() {
    loading(false);
  });

  sendform_ajax_req.fail(function(jqXHR, textStatus, errorThrown) {
    // Not a JSON response
    if (jqXHR.getResponseHeader('content-type').indexOf('json') === -1) {
      console.log(jqXHR.responseText);
      show_error(t('messages', 'error_interfacefailure'), t('messages', 'error_oops'));
      errorFunc('');
      return;
    }

    // jQuery doesn't handle JSON for responses with 4xx or 5xx codes
    var data = $.parseJSON(jqXHR.responseText);

    if (data.result === 'EXCEPTION') {
      exceptionFunc(data.message);
    }

    if (data.result === 'ERROR') {
      errorFunc(data.message);
    }
  });

  sendform_ajax_req.done(function(data, textStatus, jqXHR) {
    if (data.result !== 'SUCCESS') {
      show_error(t('messages', 'internal_server_error'), '');
      errorFunc('');
      return;
    }

    successFunc(data.data);
  });
};


/**
 * Sets datepicker options
 */
var set_default_datepicker_options = function set_default_datepicker_options() {
  $.datepicker.setDefaults({constrainInput: true});
  $.datepicker.setDefaults({dateFormat: AgenDAVDateAndTime.datepickerFormat[AgenDAVUserPrefs.date_format]});
};

/*
 * Updates the calendar list and generates eventSources for fullcalendar
 */

var update_calendar_list = function update_calendar_list(maskbody) {
  if (maskbody) {
    loading(true);
  }

  var updcalendar_ajax_req = $.ajax({
    url: AgenDAVConf.base_app_url + 'calendars',
    cache: false,
    dataType: 'json'
  });

  updcalendar_ajax_req.then(function() {
    if (maskbody) {
      loading(false);
    }
  });

  updcalendar_ajax_req.fail(function(jqXHR, textStatus, errorThrown) {
    var message = errorThrown;

    // Avoid double warning if the session expired
    if (jqXHR.status === undefined || jqXHR.status != 401) {
      message = jqXHR.responseJSON.message;
      show_error(t('messages', 'error_loading_calendar_list'), message);
    }
  });

  updcalendar_ajax_req.done(function(data, textStatus, jqXHR) {
    var was_hidden = {};
    var is_first_load = $('.calendar_list li.available_calendar').length === 0;
    var hide_all = is_first_load && AgenDAVConf.calendar_start_hidden === true;

    // Remove old eventSources and remove every list item
    $('.calendar_list li.available_calendar').each(function(index) {
      var data = $(this).data();
      $('#calendar_view').fullCalendar('removeEventSource',
        data.eventsource);

      if ($(this).hasClass('hidden_calendar')) {
        was_hidden[data.calendar] = true;
      }

      $(this).remove();
    });

    var count = 0,
      count_shared = 0,
      count_subscribed = 0,
      own_calendars = document.createDocumentFragment(),
      shared_calendars = document.createDocumentFragment(),
      subscribed_calendars = document.createDocumentFragment(),
      collected_event_sources = [];

    var calendars = data;

    calendars.sort(function(a, b) {
      var order_a = parseInt(a.order, 10);
      var order_b = parseInt(b.order, 10);

      if (isNaN(order_a)) {
        order_a = 0;
      }
      if (isNaN(order_b)) {
        order_b = 0;
      }

      if (order_a !== order_b) {
        return order_a - order_b;
      }

      return (a.displayname || '').localeCompare(b.displayname || '');
    });

    $.each(calendars, function(key, calendar) {
      // This is a hidden calendar
      if (AgenDAVUserPrefs.hidden_calendars[calendar.calendar] !== undefined) {
        return true; // Equivalent to 'continue' inside a $.each
      }
      count++;

      // Some values need to be generated
      if (calendar.color === undefined || calendar.color === null) {
        calendar.color = AgenDAVConf.default_calendar_color;
      } else {
        calendar.color = calendar.color.substr(0,7);
      }
      calendar.fg = fg_for_bg(calendar.color);

      var li = generate_calendar_entry(calendar);

      if (calendar.calendar === AgenDAVUserPrefs.default_calendar) {
        li.addClass('default_calendar');
      }

      if (hide_all || was_hidden[calendar.calendar]) {
        li.addClass('hidden_calendar');
      } else {
        collected_event_sources.push($(li).data().eventsource);
      }

      if (calendar.is_shared === true) {
        count_shared++;
        shared_calendars.appendChild(li[0]);
      } else if (calendar.is_subscribed === true) {
        count_subscribed++;
        subscribed_calendars.appendChild(li[0]);
      } else {
        own_calendars.appendChild(li[0]);
      }

    });

    // No calendars?
    if (count === 0) {
      // Some CalDAV servers (e.g. DAViCal) create first calendar on first
      // login. Let's reload calendar list again
      var last_calendar_count = $('#calendar_view').data('calendar-count');

      if (last_calendar_count === undefined) {
        $('#calendar_view').data('calendar-count', 0);
        setTimeout(function() {
          update_calendar_list(false);
        }, 1);
        return;
      }

      // Calendar list received empty twice
      show_error(t('messages','notice_no_calendars'), '');
      $('#shortcut_add_event').attr('disabled', 'disabled');
      return;
    }

    $('#calendar_view').data('calendar-count', count);

    $('#own_calendar_list ul')[0]
      .appendChild(own_calendars);

    // Hide unused block
    if (count_shared === 0) {
      $('#shared_calendar_list').hide();
    } else {
      $('#shared_calendar_list ul')[0]
        .appendChild(shared_calendars);
      $('#shared_calendar_list').show();
    }
    if (AgenDAVConf.enable_calendar_subscriptions) {
      if (count_subscribed > 0) {
        $('#subscribed_calendar_list ul')[0]
          .appendChild(subscribed_calendars);
      }
      $('#subscribed_calendar_list').show();
    } else {
      $('#subscribed_calendar_list').hide();
    }

    // Add event sources
    while (count--) {
      $('#calendar_view').fullCalendar('addEventSource',
        collected_event_sources[count]);
    }

    if (AgenDAVConf.calendar_read_only !== true) {
      $('#shortcut_add_event').removeAttr('disabled');
    }

  });
};

/**
 * Function used to query the server for events
 */
var generate_event_source = function generate_event_source(calendar, is_subscribed) {
  var ajax_options = {
      // If #calendar is not used, Fullcalendar will be confused when
      // calling removeEventSource, and will remove all calendars
      url: AgenDAVConf.base_app_url + 'events#' + calendar,
      cache: false,
      data: {
        calendar: calendar,
        is_subscribed: is_subscribed
      },
      error: function (jqXHR, textStatus, errorThrown) {
        if (jqXHR.status === 403) {
          mark_calendar_warning($('.calendar_list [data-calendar-url="' + calendar + '"]'),
              t('labels', 'calendar_not_readable'));
        } else {
          show_error(t('messages', 'error_interfacefailure'),
              t('messages', 'error_loadevents', { '%cal' : calendar }));
        }
      }
  };

  return ajax_options;
};

/**
 * Keeps session alive. Sends a request every 60 seconds
 */
var keep_session_active = function keep_session_active() {
  var sessrefresh_ajax_req = $.ajax({
    url: AgenDAVConf.base_app_url + 'keepalive',
    cache: false,
    method: 'GET'
  });

  sessrefresh_ajax_req.done(function(data, textStatus, jqXHR) {
      setTimeout(function() {
        keep_session_active();
      }, 60000);
  });
};

/**
 * Generates a new calendar entry
 */
var generate_calendar_entry = function generate_calendar_entry(data) {
  var eventsource = generate_event_source(data.calendar, data.is_subscribed);
  eventsource.color = data.color;
  eventsource.textColor = data.fg;

  // Shared calendars
  if (data.is_shared === true && data.writable === false) {
    eventsource.editable = false;
  }

  data.eventsource = eventsource;

  var $out;

  render_template('calendar_list_entry', data, function(out) {
    $out = $(out);

    // Associate data + eventsource to new list item
    $out.data(data);

    // Disable text selection on this (useful for dblclick)
    $out.disableSelection();

    if (AgenDAVConf.calendar_read_only === true) {
      $out.find('i.cfg').remove();
    }
  });

  return $out;
};

/**
 * Gets calendar data from its internal name
 */
var get_calendar_data = function get_calendar_data(calendar_url) {
  var matches = $('.calendar_list').find('[data-calendar-url="'+calendar_url+'"]');

  if (matches.length == 1) {
    return $(matches[0]).data();
  }
};

/**
 * Gets calendar display name from its internal name
 */
var get_calendar_displayname = function get_calendar_displayname(calendar_url) {
  var data = get_calendar_data(calendar_url);

  if (data === undefined || data.displayname === undefined) {
    return '(?)';
  } else {
    return data.displayname;
  }
};


/*
 * Reloads an event source
 */
var reload_event_source = function reload_event_source(cal) {
  var eventsource;

  $('.calendar_list li.available_calendar').each(function(index) {
    var thiscal = $(this).data();
    if (thiscal.calendar == cal) {
      eventsource = thiscal.eventsource;
      return false; // stop looking for calendar
    }
  });

  if (eventsource !== undefined) {
    $('#calendar_view').fullCalendar('removeEventSource', eventsource);
    $('#calendar_view').fullCalendar('addEventSource', eventsource);
  } else {
    show_error(t('messages', 'error_interfacefailure'),
        t('messages', 'error_calendarnotfound', {'%calendar' : cal }));
  }

};

/**
 * Returns a foreground color for a given background
 */
var fg_for_bg = function fg_for_bg(color) {
  var colr = parseInt(color.substr(1), 16);

  var is_dark = (colr >>> 16) + // R
    ((colr >>> 8) & 0x00ff) + // G
    (colr & 0x0000ff) < 500; // B

  return (is_dark) ? '#ffffff' : '#000000';
};


/**
 * This method is called when a session has expired
 */
var session_expired = function session_expired() {
  $('.ui-dialog-content').dialog('close');

  show_error(t('messages', 'error_sessexpired'),
      t('messages', 'error_loginagain'));
  setTimeout(function() {
    window.location = AgenDAVConf.base_url;
  }, 2000);
};

/**
 * Event render
 */
var event_render_callback = function event_render_callback(event, element) {
  // Icons
  var icons = [];

  if (event.color) {
    element.css('background-color', event.color);
    element.css('color', fg_for_bg(event.color));
  }

  // STATUS: CANCELLED is struck through, TENTATIVE is dimmed
  if (event.status === 'CANCELLED') {
    element.addClass('event-status-cancelled');
  }
  if (event.status === 'TENTATIVE') {
    element.addClass('event-status-tentative');
  }

  if (event.rrule !== undefined) {
    icons.push('fa-repeat');
  }
  if (event.reminders !== undefined && event.reminders.length > 0) {
    icons.push('fa-bell-o');
  }

  // Prepend icons
  if (icons.length !== 0) {
    var icon_html = $('<span class="fc-event-icons"></span>');
    $.each(icons, function(n, i) {
      icon_html.append('<i class="fa ' + i + '"></i>');
    });

    element.find('.fc-title').append(icon_html);
  }

  // Hover tooltip with full time and title
  var fmt = AgenDAVDateAndTime.momentFormat[AgenDAVUserPrefs.time_format];
  // FullCalendar sets end to null on zero-duration events, so show no end time
  var end = event.end ? ' - ' + event.end.format(fmt) : '';
  var tooltip = event.allDay
    ? event.title
    : event.start.format(fmt) + end + ' ' + event.title;
  element.attr('title', tooltip);

};

/**
 * Event click
 */
var event_click_callback = function event_click_callback(event,
    jsEvent, view) {

  var caldata = get_calendar_data(event.calendar);

  if (caldata === undefined) {
    show_error(t('messages', 'error_interfacefailure'),
        t('messages', 'error_calendarnotfound', {'%calendar' : event.calendar }));
    return;
  }

  var event_data = $.extend({},
    event,
    { caldata: caldata }
  );

  if (
      AgenDAVConf.calendar_read_only === true
      || caldata.writable === false
  ) {
    event_data.disable_actions = true;
  }

  // Event details popup (frontend-upgrade/components/EventDetails.svelte).
  // The dates are formatted here until Moment.js goes. The popup hands the
  // event to the delete, duplicate and modify dialogs of the new frontend.
  var details = {
    id: event_data.id,
    title: event_data.title,
    readable_dates: AgenDAVDateAndTime.formatEventDates(event_data),
    calendar_name: caldata.displayname,
    calendar_color: caldata.color,
    location: event_data.location,
    description: event_data.description,
    reminders: event_data.reminders || [],
    actions: event_data.disable_actions !== true,

    recurrent: event_data.rrule !== undefined,

    // The event for the dialogs; dates without offset are wall clock times
    calendar: event_data.calendar,
    uid: event_data.uid,
    href: event_data.href,
    etag: event_data.etag,
    recurrence_id: event_data.recurrence_id,
    rrule: event_data.rrule,
    has_exceptions: event_data.has_exceptions,
    start: event_data.start.format(),
    end: event_data.end ? event_data.end.format() : null,
    allDay: event_data.allDay,
    color: event_data.color,
    icalendar_class: event_data.icalendar_class,
    transp: event_data.transp
  };

  document.dispatchEvent(new CustomEvent('agendav:show-event-details', {
    detail: { event: details, pageX: jsEvent.pageX, pageY: jsEvent.pageY }
  }));


};

/**
 * Calendar slots dragging
 */
var slots_drag_callback = function slots_drag_callback(start, end, jsEvent, view) {
  var pass_allday = false;

  // In month view, start and end are passed as date-only moment objects
  if (view.name != 'month' && !start.hasTime()) {
    pass_allday = true;
  }

  if (view.name == 'month' || pass_allday === true) {
    end.subtract(1, 'day');
  }

  // Unselect every single day/slot
  $('#calendar_view').fullCalendar('unselect');

  // Event dialog (frontend-upgrade/components/EventDialog.svelte). Dates
  // without offset are wall clock times in the user's time zone.
  document.dispatchEvent(new CustomEvent('agendav:show-event-create', {
    detail: { start: start.format(), end: end.format(), allDay: pass_allday, view: view.name }
  }));
};

/**
 * Event resizing
 */

var event_resize_callback = function event_resize_callback(event, delta, revertFunc, jsEvent, ui, view ) {
  var allDay = !event.start.hasTime();

  event_alter('resize', event, delta, allDay, revertFunc, jsEvent, ui, view);
};

/**
 * Event drag and drop
 */

var event_drop_callback = function event_drop_callback(event, delta, revertFunc, jsEvent, ui, view) {
  var allDay = !event.start.hasTime();

  event_alter('drop', event, delta, allDay, revertFunc, jsEvent, ui, view);
};


/**
 * Event alter via drag&drop or resizing it
 */
var event_alter = function event_alter(alterType, event, delta, allDay, revertFunc, jsEvent, ui, view) {
  var fake_form = {
    url: AgenDAVConf.base_app_url + 'events/' + alterType,
    data: {
      uid: event.uid,
      calendar: event.calendar,
      etag: event.etag,
      delta: delta.asMinutes(),
      allday: allDay,
      was_allday: event.orig_allday,
      timezone: AgenDAVUserPrefs.timezone,
    }
  };

  // Pass RECURRENCE-ID if event is recurrent
  if (event.rrule !== undefined) {
      fake_form.data.recurrence_id = event.recurrence_id;
  }

  fake_form.data[csrf_id] = get_csrf_token();

  send_form({
    form_object: fake_form,
    success: function(data) {
      var is_recurrent = (event.rrule !== undefined);

      // Update ETag for all instances
      updateEvents(event.id, is_recurrent, { etag: data.etag });

      // Set orig_allday just for this instance
      updateEvents(event.id, false, { orig_allday: event.allDay });

      // Update is_exception and has_exceptions for recurrent events
      if (is_recurrent) {
        updateEvents(event.id, true, { has_exceptions: true });
        updateEvents(event.id, false, { is_exception: true });
      }
    },
    exception: function(data) {
      show_error(t('messages', 'error_modfailed'), data);
      revertFunc();
    },
    error: function() {
      revertFunc();
    }
  });
};

// Shows a calendar
var show_calendar = function show_calendar(calendar_obj) {
  $('#calendar_view').fullCalendar('addEventSource', calendar_obj.data().eventsource);
  calendar_obj.removeClass('hidden_calendar');
};

// Hides a calendar
var hide_calendar = function hide_calendar(calendar_obj) {
  $('#calendar_view').fullCalendar('removeEventSource', calendar_obj.data().eventsource);
  calendar_obj.addClass('hidden_calendar');
};

// Toggles calendar visibility
var toggle_calendar = function toggle_calendar(calendar_obj) {
  if (calendar_obj.hasClass('hidden_calendar')) {
    show_calendar(calendar_obj);
  } else {
    hide_calendar(calendar_obj);
  }
};

// Show warning - Grays out a calendar and shows a warning icon with a given tooltip message
var mark_calendar_warning = function mark_calendar_warning(calendar_obj, message) {
  hide_calendar(calendar_obj);

  var icon = calendar_obj.find('i.calendar_warning');
  if (icon.length === 0) {
    icon = $('<i>').addClass('calendar_warning fa fa-exclamation-triangle');
    calendar_obj.find('span.icons').prepend(icon);
  }
  icon.attr('title', message);
  calendar_obj.attr('title', message);
};

// Gets csrf token value
var get_csrf_token = function get_csrf_token() {
  return csrf_value;
};

// Loading indicator
var loading = function loading(status) {
  var $loading = $('#loading');
  var $refresh = $('#button-refresh');
  if (status === false) {
    $refresh.removeAttr('disabled');
    $loading.hide();
  } else {
    $refresh.attr('disabled', 'disabled');
    $loading.show();
  }
};

// Printing helpers

var beforePrint = function beforePrint() {
  // Prepare calendar for printing
  $('#calendar_view').addClass('printing');
  $('#calendar_view').fullCalendar('render');
};

var afterPrint = function afterPrint() {
  $('#calendar_view').removeClass('printing');
  $('#calendar_view').fullCalendar('render');
};


// Apply printing helpers to document
var setup_print_tweaks = function setup_print_tweaks() {
  if (window.matchMedia) {
    var mediaQueryList = window.matchMedia('print');
    mediaQueryList.addListener(function(mql) {
        if (mql.matches) {
          beforePrint();
        } else {
          afterPrint();
        }
    });
  }

  window.onbeforeprint = beforePrint;
  window.onafterprint = afterPrint;
};

// Renders a template
//
var render_template = function render(template_name, template_data, callback) {
  dust.render(template_name, dustbase.push(template_data), function(err, out) {
    if (err !== null) {
      show_error(t('messages', 'error_interfacefailure'), err.message);
      return;
    }

    callback(out);
  });
};

// Check required fields
// Returns false if any of the required fields has no value
var check_required_fields = function check_required_fields(form) {
  var result = true;
  form.find('input:required').each(function() {
    if ($(this).val() === '') {
      $(this).parent().addClass('has-error');
      $(this).focus();
      result = false;
      return true; // Skip to next iteration
    }

    $(this).parent().removeClass('has-error');
  });

  return result;
};

/**
 * Loads localized strings
 *
 * @param data Array of translations
 */
var setTranslations = function setTranslations(data) {
  AgenDAVConf.i18n = data;

  // Localized names
  set_default_datepicker_options();

};

/**
 * Function that translates a given label/message
 *
 * @param string domain Message domain (labels, messages, etc)
 * @param string key Message to translate
 * @param Object params Optional parameters
 * @return string
 */
var t = function t(domain, key, params) {
  var full_key = domain + '.' + key;
  var result = AgenDAVConf.i18n[full_key];

  if (result === undefined) {
    return full_key;
  }

  for (var i in params) {
    result = result.replace(i, params[i]);
  }

  return result;
};

/**
 * Callback used to translate RRULE explanations
 * t() is not used because rrule.js expects a 'gettext' type
 * callback to be received
 *
 * @param string key Message identifier
 * @return string
 */
var rrule_gettext = function rrule_gettext(key) {
  return t('rrule', key);
};


/**
 * Updates Fullcalendar events several attributes (ETag, etc) that match the
 * passed id
 *
 * @param string id Event id
 * @param bool is_recurrent true if this event repeats
 * @param Object new_properties List of properties to be updated
 */
var updateEvents = function updateEvents(id, is_recurrent, new_properties) {
  var filter = generateIdFilter(id, is_recurrent);

  var events = $('#calendar_view').fullCalendar('clientEvents', filter);

  for (var i=0;i<events.length;i++) {
    for (var property in new_properties) {
      events[i][property] = new_properties[property];
    }
  }
  $('#calendar_view').fullCalendar('updateEvents', events);

  return events.length;
};

/**
 * Removes Fullcalendar events that match the passed id. Useful for
 * recurrent events
 *
 * @param string id Event id
 * @param bool wildcard true to remove all instances of a recurrent event
 * @param string etag ETag of recurrent event, in case this was a single instance removal
 */
var removeEvents = function removeEvents(id, wildcard, etag) {
  // TODO recurrence-ids
  var filter = generateIdFilter(id, wildcard);

  $('#calendar_view').fullCalendar('removeEvents', filter);

  // Update ETag when removing a single instance
  if (wildcard === false && typeof etag !== "undefined") {
      updateEvents(id, true, { etag: etag });
  }
};

/**
 * Generates a filter to search for events, based on a given id
 * and an optional wildcard setting, useful for recurrent events
 *
 * @param string id
 * @param bool wildcard
 */
var generateIdFilter = function generateIdFilter(id, wildcard) {
  var result = id;

  // Look for events with id 'passed_id@*'
  if (wildcard === true) {
    var parts = id.split('@');
    var match_id = parts[0];

    result = function(event) {
      if (event.id === undefined) {
        return false;
      }

      return event.id === id || (event.id.substring(0, match_id.length + 1) == match_id + '@');
    };
  }

  return result;
};

/**
 * Sets a default error handler for AJAX requests, so a 401 will be understood
 * as an expired session
 */
var handle_expired_session = function handle_expired_session() {
  $(document).ajaxError(function(event, jqxhr, settings, thrownError) {
    if (jqxhr.status !== undefined && jqxhr.status == 401) {
      session_expired();
    }
  });
};
