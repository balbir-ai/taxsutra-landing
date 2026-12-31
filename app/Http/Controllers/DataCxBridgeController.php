<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class DataCxBridgeController extends Controller
{
    public function script(): Response
    {
        $enabled = Setting::getValue('datacx_enabled', '1') === '1';
        $rawKey = trim((string) Setting::getValue('datacx_key', ''));
        $endpoint = trim((string) Setting::getValue('datacx_endpoint', 'https://cdp.d8a.cx/v1/track'));
        $eventName = trim((string) Setting::getValue('datacx_event_name', 'landing_page_form_submitted'));

        if (!$enabled || $rawKey === '') {
            return response('// DataCX integration is disabled or key is not configured.', 200, [
                'Content-Type' => 'application/javascript; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        }

        $pageEndpoint = preg_replace('/\/track$/i', '/page', $endpoint) ?: $endpoint;

        $config = json_encode([
            'endpoint' => $endpoint,
            'pageEndpoint' => $pageEndpoint,
            'auth' => $this->formatAuthHeader($rawKey),
            'trackUrl' => '/datacx-track',
            'eventName' => $eventName,
        ], JSON_UNESCAPED_SLASHES);

        $js = <<<JS
(() => {
  const CONFIG = {$config};

  function uuidv4() {
    if (crypto && typeof crypto.randomUUID === 'function') {
      return crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
      const r = (Math.random() * 16) | 0;
      const v = c === 'x' ? r : (r & 0x3) | 0x8;
      return v.toString(16);
    });
  }

  function getAnonymousId() {
    try {
      let id = localStorage.getItem('taxsutra_datacx_anon_id');
      if (!id) {
        id = uuidv4();
        localStorage.setItem('taxsutra_datacx_anon_id', id);
      }
      return id;
    } catch (_) {
      return uuidv4();
    }
  }

  function getSessionId() {
    try {
      let sid = sessionStorage.getItem('taxsutra_datacx_session_id');
      if (!sid) {
        sid = String(Date.now());
        sessionStorage.setItem('taxsutra_datacx_session_id', sid);
      }
      return Number(sid);
    } catch (_) {
      return Date.now();
    }
  }

  function getUtmParams() {
    const params = new URLSearchParams(window.location.search);
    const campaign = {};
    ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'].forEach((key) => {
      if (params.has(key)) campaign[key.replace('utm_', '')] = params.get(key);
    });
    return campaign;
  }

  function getTimezoneOffsetString() {
    const offsetMin = -new Date().getTimezoneOffset();
    const sign = offsetMin >= 0 ? '+' : '-';
    const abs = Math.abs(offsetMin);
    const hh = String(Math.floor(abs / 60)).padStart(2, '0');
    const mm = String(abs % 60).padStart(2, '0');
    return 'GMT' + sign + hh + mm;
  }

  function showFormFeedback(form, message, isError) {
    let statusEl = form.querySelector('#formStatus, .form-status, [data-datacx-status]');
    if (!statusEl) {
      statusEl = document.createElement('div');
      statusEl.setAttribute('data-datacx-status', '1');
      statusEl.style.marginTop = '12px';
      statusEl.style.padding = '12px';
      statusEl.style.borderRadius = '7px';
      statusEl.style.fontSize = '13px';
      form.appendChild(statusEl);
    }
    statusEl.textContent = message;
    statusEl.style.display = 'block';
    statusEl.classList.add('show');
    if (isError) {
      statusEl.style.background = '#fee2e2';
      statusEl.style.color = '#991b1b';
    } else {
      statusEl.style.background = '#edf7f2';
      statusEl.style.color = '#23654d';
    }
  }

  function buildContext(traits) {
    const refUrl = document.referrer || '';
    let refDomain = '';
    try {
      refDomain = refUrl ? new URL(refUrl).hostname : '';
    } catch (_) {}

    return {
      traits: traits || {},
      sessionId: getSessionId(),
      sessionStart: true,
      app: {
        name: 'RudderLabs JavaScript SDK',
        namespace: 'com.rudderlabs.javascript',
        version: '3.37.1',
        installType: 'cdn',
      },
      library: {
        name: 'RudderLabs JavaScript SDK',
        version: '3.37.1',
        snippetVersion: '3.0.3',
        variant: 'modern',
      },
      userAgent: navigator.userAgent,
      os: { name: '', version: '' },
      locale: navigator.language || 'en-US',
      screen: {
        width: window.screen.width,
        height: window.screen.height,
        density: window.devicePixelRatio || 1,
        innerWidth: window.innerWidth,
        innerHeight: window.innerHeight,
      },
      campaign: getUtmParams(),
      page: {
        path: window.location.pathname,
        referrer: refUrl,
        referring_domain: refDomain,
        search: window.location.search,
        title: document.title,
        url: window.location.href,
        tab_url: window.location.href,
        initial_referrer: refUrl || '\$direct',
        initial_referring_domain: refDomain,
      },
      timezone: getTimezoneOffsetString(),
    };
  }

  function getSavedUserId() {
    try {
      return localStorage.getItem('taxsutra_datacx_user_id') || '';
    } catch (_) {
      return '';
    }
  }

  function saveUserId(id) {
    if (!id) return;
    try {
      localStorage.setItem('taxsutra_datacx_user_id', id);
    } catch (_) {}
  }

  async function sendToDataCx(targetUrl, payload) {
    const serialized = JSON.stringify(payload);
    try {
      return await fetch(targetUrl, {
        method: 'POST',
        mode: 'cors',
        credentials: 'omit',
        keepalive: true,
        headers: {
          'accept': 'application/json',
          'accept-language': navigator.language || 'en-US,en;q=0.9',
          'anonymousid': btoa(payload.anonymousId),
          'authorization': CONFIG.auth,
          'content-type': 'application/json;charset=UTF-8',
          'sentat': payload.sentAt,
        },
        body: serialized,
      });
    } catch (_corsOrNetworkErr) {
      return await fetch(CONFIG.trackUrl, {
        method: 'POST',
        keepalive: true,
        headers: {
          'accept': 'application/json',
          'content-type': 'application/json;charset=UTF-8',
        },
        body: serialized,
      });
    }
  }

  function sendPageView() {
    const nowIso = new Date().toISOString();
    const anonymousId = getAnonymousId();
    const userId = getSavedUserId();
    const context = buildContext(userId ? { email: userId } : {});
    sendToDataCx(CONFIG.pageEndpoint, {
      type: 'page',
      name: document.title,
      properties: context.page,
      channel: 'web',
      context,
      originalTimestamp: nowIso,
      messageId: uuidv4(),
      userId,
      anonymousId,
      integrations: { All: true },
      sentAt: nowIso,
    }).catch(() => {});
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', sendPageView, { once: true });
  } else {
    sendPageView();
  }

  document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) return;
    const el = target.closest('a, button:not([type="submit"]), [role="button"], summary, [data-datacx-cta]');
    if (!el || el.dataset.datacxIgnore === 'true') return;

    const tag = el.tagName.toLowerCase();
    const isCta = el.classList.contains('btn') || el.hasAttribute('data-datacx-cta') || el.classList.contains('topic-card') || el.classList.contains('panel-link');
    const defaultEvent = isCta ? 'cta_clicked' : (tag === 'button' || el.getAttribute('role') === 'button' ? 'button_clicked' : 'link_clicked');
    const eventName = el.dataset.datacxEvent || defaultEvent;

    const props = {
      text: (el.innerText || el.textContent || el.getAttribute('aria-label') || '').replace(/\s+/g, ' ').trim().slice(0, 150),
      href: el.getAttribute('href') || '',
      element_id: el.getAttribute('id') || '',
      element_tag: tag,
      page_path: window.location.pathname,
      page_url: window.location.href,
      page_title: document.title,
    };

    Object.keys(el.dataset || {}).forEach((k) => {
      if (k !== 'datacxEvent' && k !== 'datacxIgnore' && k !== 'datacxCta') {
        props[k] = el.dataset[k];
      }
    });

    const nowIso = new Date().toISOString();
    const anonymousId = getAnonymousId();
    const userId = getSavedUserId();
    const context = buildContext(userId ? { email: userId } : {});

    sendToDataCx(CONFIG.endpoint, {
      properties: props,
      event: eventName,
      type: 'track',
      channel: 'web',
      context,
      originalTimestamp: nowIso,
      messageId: uuidv4(),
      userId,
      anonymousId,
      integrations: { All: true },
      sentAt: nowIso,
    }).catch(() => {});
  }, true);

  document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.dataset.datacxIgnore === 'true') return;

    if (!form.reportValidity()) {
      return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();

    const submitBtn = form.querySelector('[type="submit"]');
    const originalBtnHtml = submitBtn ? submitBtn.innerHTML : null;
    if (submitBtn) {
      submitBtn.disabled = true;
    }

    const formData = new FormData(form);
    const properties = {};
    formData.forEach((value, key) => {
      if (typeof value === 'string') {
        properties[key] = value;
      }
    });

    const formId = (form.getAttribute('id') || '').trim();
    const formName = (form.getAttribute('name') || '').trim();
    const eventName = form.dataset.datacxEvent || formId || formName || CONFIG.eventName;
    const nowIso = new Date().toISOString();
    const anonymousId = getAnonymousId();
    const email = properties.email || properties.work_email || '';
    if (email) saveUserId(email);

    const payload = {
      properties,
      event: eventName,
      type: 'track',
      channel: 'web',
      context: buildContext({
        email,
        action_name: eventName + '_identified',
      }),
      originalTimestamp: nowIso,
      messageId: uuidv4(),
      userId: email || anonymousId,
      anonymousId,
      integrations: { All: true },
      sentAt: nowIso,
    };

    try {
      const response = await sendToDataCx(CONFIG.endpoint, payload);

      if (!response.ok) {
        throw new Error('HTTP ' + response.status);
      }

      showFormFeedback(form, 'Thank you! Your enquiry has been submitted successfully.', false);
      form.dispatchEvent(new CustomEvent('taxsutra:datacx-submitted', { detail: payload }));
    } catch (err) {
      showFormFeedback(form, 'Sorry, we could not submit your enquiry right now. Please try again.', true);
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        if (originalBtnHtml !== null) submitBtn.innerHTML = originalBtnHtml;
      }
    }
  }, true);
})();
JS;

        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function track(Request $request): JsonResponse
    {
        $enabled = Setting::getValue('datacx_enabled', '1') === '1';
        $rawKey = trim((string) Setting::getValue('datacx_key', ''));
        $endpoint = trim((string) Setting::getValue('datacx_endpoint', 'https://cdp.d8a.cx/v1/track'));

        if (!$enabled || $rawKey === '') {
            return response()->json(['error' => 'DataCX integration is not configured.'], 422);
        }

        $rawBody = $request->getContent();
        $payload = json_decode($rawBody, true);
        if (!is_array($payload) || empty($payload)) {
            return response()->json(['error' => 'Invalid JSON payload.'], 400);
        }

        $authHeader = $this->formatAuthHeader($rawKey);
        $anonymousId = (string) ($payload['anonymousId'] ?? '');
        $sentAt = (string) ($payload['sentAt'] ?? now()->toIso8601String());

        try {
            $headers = [
                'accept' => 'application/json',
                'accept-language' => $request->header('Accept-Language', 'en-US,en;q=0.9'),
                'anonymousid' => base64_encode($anonymousId),
                'authorization' => $authHeader,
                'sentat' => $sentAt,
            ];

            if ($request->userAgent()) {
                $headers['user-agent'] = $request->userAgent();
            }
            if ($request->header('Origin')) {
                $headers['origin'] = $request->header('Origin');
            }
            if ($request->header('Referer')) {
                $headers['referer'] = $request->header('Referer');
            }

            $targetEndpoint = ($payload['type'] ?? 'track') === 'page'
                ? (preg_replace('/\/track$/i', '/page', $endpoint) ?: $endpoint)
                : $endpoint;

            $response = Http::timeout(15)
                ->withHeaders($headers)
                ->withBody($rawBody, 'application/json;charset=UTF-8')
                ->post($targetEndpoint);

            if ($response->failed()) {
                Log::warning('DataCX upstream error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'error' => 'DataCX upstream error',
                    'status' => $response->status(),
                    'details' => $response->body(),
                ], 502);
            }
        } catch (Throwable $e) {
            Log::error('DataCX connection error', ['message' => $e->getMessage()]);

            return response()->json([
                'error' => 'DataCX connection error',
                'details' => $e->getMessage(),
            ], 502);
        }

        return response()->json([
            'ok' => true,
            'upstream_status' => $response->status(),
            'upstream_body' => $response->body(),
        ], 200);
    }

    private function formatAuthHeader(string $rawKey): string
    {
        $rawKey = trim($rawKey, " \t\n\r\0\x0B\"'");

        if (stripos($rawKey, 'Basic ') === 0) {
            return $rawKey;
        }

        $decoded = base64_decode($rawKey, true);
        if ($decoded !== false && base64_encode($decoded) === $rawKey && str_contains($decoded, ':')) {
            return 'Basic ' . $rawKey;
        }

        $credentials = str_contains($rawKey, ':') ? $rawKey : $rawKey . ':';

        return 'Basic ' . base64_encode($credentials);
    }
}
