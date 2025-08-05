<?php

namespace App\Services;

use Google_Client;
use Google_Service_Calendar;
use Google_Service_Calendar_Event;
use Google_Service_Calendar_EventDateTime;

class GoogleCalendarService
{
    protected $client;
    protected $calendarService;

    public function __construct()
    {
        $this->client = new Google_Client();
        $this->client->setApplicationName('Lesson Booking App');
        $this->client->setScopes(Google_Service_Calendar::CALENDAR);
        $this->client->setAuthConfig(storage_path('app/google/credentials.json'));
        $this->client->setAccessType('offline');


        $accessToken = json_decode(file_get_contents(storage_path('app/google/token.json')), true);
        $this->client->setAccessToken($accessToken);

        if ($this->client->isAccessTokenExpired()) {
            if ($this->client->getRefreshToken()) {
                $this->client->fetchAccessTokenWithRefreshToken($this->client->getRefreshToken());
                file_put_contents(storage_path('app/google/token.json'), json_encode($this->client->getAccessToken()));
            } else {
                return null;
            }
        }

        $this->calendarService = new Google_Service_Calendar($this->client);
    }

    // public function createEventWithMeet($eventDetails)
    // {
    //     $event = new Google_Service_Calendar_Event([
    //         'summary' => $eventDetails['summary'],
    //         'start' => ['dateTime' => $eventDetails['start'], 'timeZone' => 'Asia/Dhaka'],
    //         'end' => ['dateTime' => $eventDetails['end'], 'timeZone' => 'Asia/Dhaka'],
    //         'conferenceData' => [
    //             'createRequest' => [
    //                 'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
    //                 'requestId' => uniqid(),
    //             ],
    //         ],
    //     ]);

    //     $createdEvent = $this->calendarService->events->insert('primary', $event, ['conferenceDataVersion' => 1]);

    //     return [
    //         'event_id' => $createdEvent->id,
    //         'meet_link' => $createdEvent->conferenceData->entryPoints[0]->uri
    //     ];
    // }

    public function createEventWithMeet($eventDetails)
    {
        $event = new Google_Service_Calendar_Event([
            'summary' => $eventDetails['summary'],
            'start' => ['dateTime' => $eventDetails['start'], 'timeZone' => 'Asia/Dhaka'],
            'end' => ['dateTime' => $eventDetails['end'], 'timeZone' => 'Asia/Dhaka'],
            'attendees' => [
                ['email' => $eventDetails['student_email']],
                ['email' => $eventDetails['tutor_email']],
            ],
            'conferenceData' => [
                'createRequest' => [
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                    'requestId' => uniqid(),
                ],
            ],
        ]);

        $createdEvent = $this->calendarService->events->insert('primary', $event, ['conferenceDataVersion' => 1]);

        return [
            'event_id' => $createdEvent->id,
            'meet_link' => $createdEvent->conferenceData->entryPoints[0]->uri
        ];
    }




    public function updateEventWithMeet($eventDetails)
    {
        $event = $this->calendarService->events->get('primary', $eventDetails['event_id']);

        $event->setSummary($eventDetails['summary']);

        $start = new Google_Service_Calendar_EventDateTime();
        $start->setDateTime($eventDetails['start']);
        $start->setTimeZone('Asia/Dhaka');

        $end = new Google_Service_Calendar_EventDateTime();
        $end->setDateTime($eventDetails['end']);
        $end->setTimeZone('Asia/Dhaka');

        $event->setStart($start);
        $event->setEnd($end);

        $updatedEvent = $this->calendarService->events->update('primary', $event->getId(), $event, ['conferenceDataVersion' => 1]);

        return [
            'event_id' => $updatedEvent->id,
            'meet_link' => $updatedEvent->conferenceData->entryPoints[0]->uri
        ];
    }

}
