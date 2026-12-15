<?php
declare(strict_types=1);

/**
 * PB-01 (T5): an organizer publishes a draft, it waits for the admin, and the admin approves it
 * (students can see it) or rejects it with a reason (FR-07, FR-08, FR-17)
 */
final class ApprovalService {
    public function __construct(
        private EventRepository $events = new EventRepository(),
        private NotificationService $notifier = new NotificationService(),
        private EventService $eventService = new EventService(),
    ) {}

    // FR-07: a draft, or a rejected event after fixing it, goes to the admin
    public function submit(int $id, array $user): array {
        $event = $this->findOwn(
            $id,
            $user,
            ['DRAFT', 'REJECTED'],
            'Only drafts and rejected events can be published',
        );
        if ($event['date'] < date('Y-m-d')) {
            throw new HttpException(409, 'Past events cannot be published');
        }
        // T4: drafts don't hold a slot, so another event may have taken it since
        $this->eventService->checkClash($event, $id);
        $this->events->setStatus($id, 'PENDING_APPROVAL');
        return $this->events->findById($id);
    }

    // The organizer takes a waiting event back to change it
    public function withdraw(int $id, array $user): array {
        $this->findOwn(
            $id,
            $user,
            ['PENDING_APPROVAL'],
            'Only events waiting for approval can be withdrawn',
        );
        $this->events->setStatus($id, 'DRAFT');
        return $this->events->findById($id);
    }

    public function pending(): array {
        return $this->events->listPending();
    }

    // FR-17: only now can students find, open and save it
    public function approve(int $id): array {
        $event = $this->findPending($id);
        $this->events->setStatus($id, 'OPEN');
        $this->notifier->eventReviewed($event, null);
        return $this->events->findById($id);
    }

    // FR-08: the organizer is told why, and can edit the event and publish it again
    public function reject(int $id, array $body): array {
        $comment = mb_substr(trim((string) ($body['comment'] ?? '')), 0, 500);
        if ($comment === '') {
            throw new HttpException(422, 'Please give a reason for rejecting');
        }
        $event = $this->findPending($id);
        $this->events->setStatus($id, 'REJECTED', $comment);
        $this->notifier->eventReviewed($event, $comment);
        return $this->events->findById($id);
    }

    private function findOwn(int $id, array $user, array $statuses, string $refusal): array {
        $event = $this->events->findById($id) ?? throw new HttpException(404, 'Event not found');
        if ((int) $event['organizerId'] !== $user['id']) {
            throw new HttpException(403, 'You can only change your own events');
        }
        if (!in_array($event['status'], $statuses, true)) {
            throw new HttpException(409, $refusal);
        }
        return $event;
    }

    private function findPending(int $id): array {
        $event = $this->events->findById($id) ?? throw new HttpException(404, 'Event not found');
        if ($event['status'] !== 'PENDING_APPROVAL') {
            throw new HttpException(409, 'This event is not waiting for approval');
        }
        return $event;
    }
}
