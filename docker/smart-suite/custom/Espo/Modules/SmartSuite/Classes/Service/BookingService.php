<?php

namespace Espo\Modules\SmartSuite\Classes\Service;

use DateTimeImmutable;
use DateTimeZone;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Conflict;
use Espo\Core\Exceptions\NotFound;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

class BookingService
{
    public function __construct(private EntityManager $entityManager) {}

    public function getActivePageBySlug(string $slug): ?Entity
    {
        $slug = trim($slug);

        if ($slug === '') {
            return null;
        }

        $page = $this->entityManager->getRDBRepository('SrBookingPage')
            ->where(['slug' => $slug, 'status' => 'Active'])
            ->findOne();

        return $page;
    }

    public function getPageBySlugOrFail(string $slug): Entity
    {
        $page = $this->getActivePageBySlug($slug);

        if (!$page) {
            throw new NotFound("Booking page not found or inactive.");
        }

        return $page;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPublicConfig(Entity $page, ?string $date = null): array
    {
        $timezone = $this->getTimezone($page);
        $today = new DateTimeImmutable('now', $timezone);
        $date = $date ?: $today->format('Y-m-d');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !$this->isValidDate($date)) {
            throw new BadRequest("Invalid date. Use YYYY-MM-DD.");
        }

        $duration = max(5, (int) ($page->get('durationMinutes') ?: 30));
        $buffer = max(0, (int) ($page->get('bufferMinutes') ?: 0));

        return [
            'slug' => (string) $page->get('slug'),
            'title' => (string) ($page->get('title') ?: $page->get('name')),
            'description' => (string) ($page->get('description') ?? ''),
            'date' => $date,
            'durationMinutes' => $duration,
            'bufferMinutes' => $buffer,
            'timezone' => $timezone->getName(),
            'availableDays' => $page->get('availableDays') ?: [],
            'dayStart' => (string) ($page->get('dayStart') ?: '10:00'),
            'dayEnd' => (string) ($page->get('dayEnd') ?: '18:00'),
            'slots' => $this->getAvailableSlots($page, $date),
        ];
    }

    private function getTimezone(Entity $page): DateTimeZone
    {
        $name = (string) ($page->get('timezone') ?: 'UTC');

        try {
            return new DateTimeZone($name);
        } catch (\Throwable) {
            return new DateTimeZone('UTC');
        }
    }

    private function isValidDate(string $date): bool
    {
        $parts = explode('-', $date);

        return count($parts) === 3 && checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAvailableSlots(Entity $page, string $date): array
    {
        $timezone = $this->getTimezone($page);
        $utc = new DateTimeZone('UTC');

        $day = new DateTimeImmutable($date . ' 12:00:00', $timezone);
        $dayName = $day->format('l');
        $availableDays = $page->get('availableDays') ?: [];

        if (!in_array($dayName, $availableDays, true)) {
            return [];
        }

        $duration = max(5, (int) ($page->get('durationMinutes') ?: 30));
        $buffer = max(0, (int) ($page->get('bufferMinutes') ?: 0));
        $step = $duration + $buffer;

        $dayStart = $this->parseTime((string) ($page->get('dayStart') ?: '10:00'));
        $dayEnd = $this->parseTime((string) ($page->get('dayEnd') ?: '18:00'));

        if ($dayStart === null || $dayEnd === null || $dayEnd <= $dayStart) {
            return [];
        }

        $now = new DateTimeImmutable('now', $timezone);
        $hosts = $this->getActiveHosts($page);

        $slots = [];

        for ($minutes = $dayStart; $minutes + $duration <= $dayEnd; $minutes += $step) {
            $startLocal = $day->setTime(intdiv($minutes, 60), $minutes % 60);
            $endLocal = $startLocal->modify("+{$duration} minutes");

            if ($startLocal <= $now) {
                continue;
            }

            $startUtc = $startLocal->setTimezone($utc);
            $endUtc = $endLocal->setTimezone($utc);

            $available = true;
            $hostId = null;

            if ($hosts) {
                $host = $this->pickHost($hosts, $startUtc, $endUtc, (bool) $page->get('roundRobin'));

                if (!$host) {
                    $available = false;
                } else {
                    $hostId = $host->getId();
                }
            } else {
                $available = !$this->hasPageConflict((string) $page->getId(), $startUtc, $endUtc);
            }

            $slots[] = [
                'label' => $startLocal->format('H:i'),
                'date' => $date,
                'time' => $startLocal->format('H:i'),
                'endTime' => $endLocal->format('H:i'),
                'startLocal' => $startLocal->format('Y-m-d\TH:i:sP'),
                'endLocal' => $endLocal->format('Y-m-d\TH:i:sP'),
                'available' => $available,
                'hostId' => $hostId,
            ];
        }

        return $slots;
    }

    private function parseTime(string $value): ?int
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})$/', trim($value), $matches)) {
            return null;
        }

        $hours = (int) $matches[1];
        $minutes = (int) $matches[2];

        if ($hours > 23 || $minutes > 59) {
            return null;
        }

        return $hours * 60 + $minutes;
    }

    /**
     * @return array<int, Entity>
     */
    private function getActiveHosts(Entity $page): array
    {
        $hosts = $this->entityManager->getRDBRepository('SrBookingHost')
            ->where(['bookingPageId' => $page->getId(), 'isActive' => true])
            ->order('createdAt', 'ASC')
            ->find();

        $list = [];

        foreach ($hosts as $host) {
            if ($host->get('userId')) {
                $user = $this->entityManager->getEntityById('User', (string) $host->get('userId'));

                if (!$user || !$user->get('isActive')) {
                    continue;
                }
            }

            $list[] = $host;
        }

        return $list;
    }

    /**
     * @param array<int, Entity> $hosts
     */
    private function pickHost(array $hosts, DateTimeImmutable $startUtc, DateTimeImmutable $endUtc, bool $roundRobin = true): ?Entity
    {
        $eligible = [];

        foreach ($hosts as $host) {
            if (!$this->hasConflict((string) $host->getId(), $startUtc, $endUtc)) {
                $eligible[] = $host;
            }
        }

        if (!$eligible) {
            return null;
        }

        if (!$roundRobin) {
            return $eligible[0];
        }

        usort($eligible, function (Entity $a, Entity $b): int {
            return $this->countHostBookings((string) $a->getId()) <=> $this->countHostBookings((string) $b->getId());
        });

        return $eligible[0];
    }

    private function hasConflict(string $hostId, DateTimeImmutable $startUtc, DateTimeImmutable $endUtc): bool
    {
        $start = $startUtc->format('Y-m-d H:i:s');
        $end = $endUtc->format('Y-m-d H:i:s');

        $bookings = $this->entityManager->getRDBRepository('SrBooking')
            ->where([
                'hostId' => $hostId,
                'status' => ['Pending', 'Confirmed'],
            ])
            ->find();

        foreach ($bookings as $booking) {
            $bookingStart = (string) $booking->get('startDateTime');
            $bookingEnd = (string) ($booking->get('endDateTime') ?: $bookingStart);

            if ($bookingStart < $end && $bookingEnd > $start) {
                return true;
            }
        }

        return false;
    }

    private function hasPageConflict(string $pageId, DateTimeImmutable $startUtc, DateTimeImmutable $endUtc): bool
    {
        $start = $startUtc->format('Y-m-d H:i:s');
        $end = $endUtc->format('Y-m-d H:i:s');

        $bookings = $this->entityManager->getRDBRepository('SrBooking')
            ->where([
                'bookingPageId' => $pageId,
                'status' => ['Pending', 'Confirmed'],
            ])
            ->find();

        foreach ($bookings as $booking) {
            $bookingStart = (string) $booking->get('startDateTime');
            $bookingEnd = (string) ($booking->get('endDateTime') ?: $bookingStart);

            if ($bookingStart < $end && $bookingEnd > $start) {
                return true;
            }
        }

        return false;
    }

    private function countHostBookings(string $hostId): int
    {
        return $this->entityManager->getRDBRepository('SrBooking')
            ->where([
                'hostId' => $hostId,
                'status' => ['Pending', 'Confirmed'],
            ])
            ->count();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function book(Entity $page, array $data): Entity
    {
        $date = trim((string) ($data['date'] ?? ''));
        $time = trim((string) ($data['time'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $notes = trim((string) ($data['notes'] ?? ''));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !$this->isValidDate($date)) {
            throw new BadRequest("Please choose a valid date.");
        }

        if (!preg_match('/^\d{1,2}:\d{2}$/', $time)) {
            throw new BadRequest("Please choose a valid time slot.");
        }

        if ($name === '' && $email === '') {
            throw new BadRequest("Please provide your name or email.");
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new BadRequest("Please provide a valid email address.");
        }

        $timezone = $this->getTimezone($page);
        $utc = new DateTimeZone('UTC');
        $duration = max(5, (int) ($page->get('durationMinutes') ?: 30));

        $day = new DateTimeImmutable($date . ' 12:00:00', $timezone);
        $dayName = $day->format('l');
        $availableDays = $page->get('availableDays') ?: [];

        if (!in_array($dayName, $availableDays, true)) {
            throw new BadRequest("The selected date is not available for booking.");
        }

        $minutes = $this->parseTime($time);

        if ($minutes === null) {
            throw new BadRequest("Invalid time.");
        }

        $dayStart = $this->parseTime((string) ($page->get('dayStart') ?: '10:00'));
        $dayEnd = $this->parseTime((string) ($page->get('dayEnd') ?: '18:00'));

        if ($dayStart === null || $dayEnd === null || $minutes < $dayStart || $minutes + $duration > $dayEnd) {
            throw new BadRequest("The selected time is outside available hours.");
        }

        $buffer = max(0, (int) ($page->get('bufferMinutes') ?: 0));
        $step = $duration + $buffer;

        if (($minutes - $dayStart) % $step !== 0) {
            throw new BadRequest("Please select an available time slot.");
        }

        $startLocal = $day->setTime(intdiv($minutes, 60), $minutes % 60);

        if ($startLocal <= new DateTimeImmutable('now', $timezone)) {
            throw new BadRequest("The selected time has already passed.");
        }

        $endLocal = $startLocal->modify("+{$duration} minutes");
        $startUtc = $startLocal->setTimezone($utc);
        $endUtc = $endLocal->setTimezone($utc);

        $hosts = $this->getActiveHosts($page);
        $host = null;

        if ($hosts) {
            $host = $this->pickHost($hosts, $startUtc, $endUtc, (bool) $page->get('roundRobin'));

            if (!$host) {
                throw new Conflict("Sorry, this slot was just taken. Please choose another time.");
            }
        } elseif ($this->hasPageConflict((string) $page->getId(), $startUtc, $endUtc)) {
            throw new Conflict("Sorry, this slot was just taken. Please choose another time.");
        }

        $booking = $this->entityManager->getNewEntity('SrBooking');
        $booking->setMultiple([
            'name' => $name !== '' ? $name : $email,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
            'bookingPageId' => $page->getId(),
            'hostId' => $host?->getId(),
            'assignedUserId' => $host?->get('userId') ?: $page->get('assignedUserId'),
            'startDateTime' => $startUtc->format('Y-m-d H:i:s'),
            'endDateTime' => $endUtc->format('Y-m-d H:i:s'),
            'status' => 'Confirmed',
            'source' => 'Public Page',
            'description' => $notes !== '' ? $notes : null,
        ]);
        $this->entityManager->saveEntity($booking);

        return $booking;
    }

    public function renderPublicPage(Entity $page): string
    {
        $timezone = $this->getTimezone($page);
        $title = (string) ($page->get('title') ?: $page->get('name'));
        $slug = (string) $page->get('slug');
        $duration = max(5, (int) ($page->get('durationMinutes') ?: 30));
        $description = (string) ($page->get('description') ?? '');
        $today = (new DateTimeImmutable('now', $timezone))->format('Y-m-d');

        $e = fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $escapedTitle = $e($title);
        $escapedDescription = $e($description);
        $escapedTimezone = $e($timezone->getName());
        $escapedToday = $e($today);
        $escapedSlugJson = json_encode($slug, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?: '""';

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$escapedTitle} &mdash; Book a meeting</title>
<style>
  :root { --brand:#0f766e; --brand-dark:#115e59; --line:#e2e8f0; --text:#0f172a; --muted:#64748b; --bg:#f1f5f9; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif; color:var(--text); background:var(--bg); }
  .wrap { max-width:760px; margin:0 auto; padding:28px 16px 48px; }
  .card { background:#fff; border:1px solid var(--line); border-radius:16px; padding:24px; box-shadow:0 8px 30px rgba(15,23,42,.06); margin-bottom:18px; }
  h1 { margin:0 0 8px; font-size:26px; }
  .desc { color:var(--muted); margin:0 0 4px; white-space:pre-line; }
  .meta { color:var(--muted); font-size:14px; margin-top:10px; }
  label { display:block; font-weight:600; font-size:14px; margin:14px 0 6px; }
  input, textarea { width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:10px; font:inherit; background:#fff; }
  textarea { min-height:84px; resize:vertical; }
  input:focus, textarea:focus { outline:2px solid rgba(15,118,110,.25); border-color:var(--brand); }
  .row { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
  @media (max-width:600px) { .row { grid-template-columns:1fr; } }
  .slots { display:grid; grid-template-columns:repeat(auto-fill,minmax(92px,1fr)); gap:8px; margin-top:10px; }
  .slot { padding:9px 6px; border:1px solid #cbd5e1; border-radius:10px; background:#fff; cursor:pointer; font-weight:600; font-size:14px; }
  .slot:hover { border-color:var(--brand); }
  .slot.selected { background:var(--brand); color:#fff; border-color:var(--brand); }
  .slot:disabled { opacity:.4; cursor:not-allowed; text-decoration:line-through; }
  .btn { display:inline-block; margin-top:18px; width:100%; padding:12px 16px; border:0; border-radius:10px; background:var(--brand); color:#fff; font-weight:700; font-size:16px; cursor:pointer; }
  .btn:hover { background:var(--brand-dark); }
  .btn:disabled { opacity:.6; cursor:wait; }
  .msg { margin-top:14px; padding:10px 12px; border-radius:10px; font-size:14px; display:none; }
  .msg.error { background:#fef2f2; color:#b91c1c; display:block; }
  .msg.ok { background:#ecfdf5; color:#047857; display:block; }
  .empty { color:var(--muted); padding:12px 0; }
  .success { text-align:center; padding:16px 0; }
  .success .check { font-size:44px; }
  .hidden { display:none; }
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <h1>{$escapedTitle}</h1>
    <p class="desc">{$escapedDescription}</p>
    <div class="meta">Duration: {$duration} minutes &middot; Times shown in {$escapedTimezone}</div>
  </div>
  <div class="card" id="booking-card">
    <label for="date">Select a date</label>
    <input type="date" id="date" value="{$escapedToday}" min="{$escapedToday}">
    <label>Available times</label>
    <div class="slots" id="slots"><div class="empty">Loading available times...</div></div>
    <div id="form-section">
      <div class="row">
        <div><label for="name">Your name *</label><input id="name" type="text" autocomplete="name"></div>
        <div><label for="email">Email</label><input id="email" type="email" autocomplete="email"></div>
      </div>
      <div class="row">
        <div><label for="phone">Phone</label><input id="phone" type="tel" autocomplete="tel"></div>
        <div><label for="notes">Notes</label><input id="notes" type="text"></div>
      </div>
      <button class="btn" id="submit" type="button">Confirm booking</button>
      <div class="msg" id="msg"></div>
    </div>
  </div>
</div>
<script>
(function () {
  var slug = {$escapedSlugJson};
  var apiBase = '/api/v1/SmartSuite/booking';
  var selectedTime = null;
  var dateInput = document.getElementById('date');
  var slotsEl = document.getElementById('slots');
  var msgEl = document.getElementById('msg');
  var submitBtn = document.getElementById('submit');

  function showMsg(text, type) {
    msgEl.className = 'msg ' + type;
    msgEl.textContent = text;
  }
  function clearMsg() { msgEl.className = 'msg'; msgEl.textContent = ''; }

  function renderSlots(slots) {
    slotsEl.innerHTML = '';
    selectedTime = null;
    if (!slots || !slots.length) {
      var empty = document.createElement('div');
      empty.className = 'empty';
      empty.textContent = 'No available times on this date. Please choose another day.';
      slotsEl.appendChild(empty);
      return;
    }
    slots.forEach(function (slot) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'slot';
      btn.textContent = slot.label;
      btn.disabled = !slot.available;
      btn.addEventListener('click', function () {
        if (!slot.available) return;
        selectedTime = slot.time;
        Array.prototype.forEach.call(slotsEl.querySelectorAll('.slot'), function (el) { el.classList.remove('selected'); });
        btn.classList.add('selected');
        clearMsg();
      });
      slotsEl.appendChild(btn);
    });
  }

  function loadSlots() {
    clearMsg();
    slotsEl.innerHTML = '<div class="empty">Loading available times...</div>';
    fetch(apiBase + '/page/' + encodeURIComponent(slug) + '?date=' + encodeURIComponent(dateInput.value))
      .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
      .then(function (result) {
        if (!result.ok) {
          renderSlots([]);
          showMsg((result.data && result.data.message) || 'Could not load available times.', 'error');
          return;
        }
        renderSlots(result.data.slots || []);
      })
      .catch(function () {
        renderSlots([]);
        showMsg('Network error. Please try again.', 'error');
      });
  }

  dateInput.addEventListener('change', loadSlots);

  submitBtn.addEventListener('click', function () {
    clearMsg();
    var name = document.getElementById('name').value.trim();
    var email = document.getElementById('email').value.trim();
    var phone = document.getElementById('phone').value.trim();
    var notes = document.getElementById('notes').value.trim();

    if (!selectedTime) { showMsg('Please select a time slot first.', 'error'); return; }
    if (!name && !email) { showMsg('Please enter your name or email.', 'error'); return; }

    submitBtn.disabled = true;
    submitBtn.textContent = 'Booking...';

    fetch(apiBase + '/book', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ slug: slug, date: dateInput.value, time: selectedTime, name: name, email: email, phone: phone, notes: notes })
    })
      .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
      .then(function (result) {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Confirm booking';
        if (!result.ok) {
          showMsg((result.data && result.data.message) || 'Booking failed. Please try another slot.', 'error');
          loadSlots();
          return;
        }
        document.getElementById('booking-card').innerHTML =
          '<div class="success"><div class="check">&#10003;</div><h2>Booking confirmed</h2>' +
          '<p class="desc">Your meeting on <strong>' + dateInput.value + '</strong> at <strong>' + selectedTime + '</strong> has been booked.</p>' +
          '<p class="meta">A confirmation has been recorded by our team.</p></div>';
      })
      .catch(function () {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Confirm booking';
        showMsg('Network error. Please try again.', 'error');
      });
  });

  loadSlots();
})();
</script>
</body>
</html>
HTML;
    }
}
