Troubleshooting AgenDAV
=======================

If you are having problems with AgenDAV, check you have met all the
requisites and search AgenDAV logs/web server logs for error lines.

You can write to `AgenDAV general list
<http://groups.google.com/group/agendav-general>`_ asking for help. Make
sure you include the following information:

* Software details (OS, PHP version, web server you're using, CalDAV server)
* Clear description of your problem
* Important log lines

Try the following before writing:

.. _development_environment:

Development environment
-----------------------

You can switch to ``development`` environment easily by setting the environment
variable ``AGENDAV_ENVIRONMENT`` to ``dev``.

Environment variables have to be set on your webserver configuration file.
Apache lets you do it using ``SetEnv``, or even better, using ``SetEnvIf`` to
enable the development environment just for some IPs. Example::

   <Location />
      SetEnvIf Remote_Addr ^1\.2\.3\.4$ AGENDAV_ENVIRONMENT=dev
   </Location>

The development environment changes these defaults (listed at the top of
``config/default.settings.php``), unless ``settings.php`` overrides them:

- Error pages show the error details
- The log level is ``DEBUG``
- All requests to the CalDAV server and their responses are written to a
  separate HTTP log (``http-YYYY-MM-DD.log`` in ``log.path``)
- The Twig template cache is disabled

Note that your application will be slower and logs will grow really fast. The
HTTP log contains the calendar data of your users, so delete it when you are
done.

Calendars not loading behind Apache with mod_proxy_fcgi
-------------------------------------------------------

If AgenDAV login succeeds but calendars fail to load, and your Baikal or
SabreDAV server logs show::

   Sabre\Xml\ParseException: The input element to parse is empty.

the CalDAV ``REPORT`` request body is being silently dropped by Apache before
it reaches PHP. This is a known behaviour of ``mod_proxy_fcgi``: it can strip
the body of non-standard HTTP methods such as ``REPORT`` and ``PROPFIND`` when
the request uses chunked transfer encoding.

Add the following to your Apache virtual host for the CalDAV server location::

   SetEnvIf Request_Method "REPORT" proxy-sendchunked=0
   SetEnvIf Request_Method "PROPFIND" proxy-sendchunked=0

If the problem persists, also disable chunked forwarding globally for the
proxy::

   ProxyFCGISetEnvIf "true" HTTP_PROXY ""

Debug your browser status
-------------------------

Most browsers can show you network activity and JavaScript errors using its
own interfaces. They can be very handful if you happen to find a bug on
AgenDAV. Some examples of browser which include this support are:

* Mozilla Firefox with Firebug extension
* Google Chrome/Chromium with Developer Tools (no addon required)
