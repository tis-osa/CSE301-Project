-- T2 demo data: venues and events.
-- Only OPEN events are shown to users. The PENDING_APPROVAL one checks that hidden events stay hidden.

INSERT INTO venues (name) VALUES
  ('Main Hall'), ('Lecture Hall A'), ('Sports Court'), ('Library Meeting Room'), ('Student Cafe');

INSERT INTO events (title, description, category, event_date, start_time, end_time, venue_id, organizer_id, status)
SELECT e.title, e.description, e.category, DATE_ADD(CURDATE(), INTERVAL e.days DAY), e.start_time, e.end_time,
       (SELECT id FROM venues WHERE name = e.venue),
       (SELECT id FROM users WHERE email = 'organizer@jeffquant.test'),
       e.status
FROM (
  SELECT 'Welcome Festival' AS title, 'Music, food and club stands for new students.' AS description,
         'Festival' AS category, 5 AS days, '12:00' AS start_time, '16:00' AS end_time,
         'Main Hall' AS venue, 'OPEN' AS status
  UNION ALL SELECT 'Chess Tournament', 'Open chess tournament, all levels welcome.', 'Sports', 7,
         '15:00', '18:00', 'Student Cafe', 'OPEN'
  UNION ALL SELECT 'CV Writing Workshop', 'Learn how to write a CV that gets interviews.', 'Career', 9,
         '10:00', '12:00', 'Lecture Hall A', 'OPEN'
  UNION ALL SELECT 'Football Friendly', 'Staff against students, everyone can watch.', 'Sports', 14,
         '16:00', '18:00', 'Sports Court', 'OPEN'
  UNION ALL SELECT 'Study Skills Session', 'Tips for exam season from the library team.', 'Academic', 20,
         '11:00', '12:00', 'Library Meeting Room', 'OPEN'
  UNION ALL SELECT 'Robotics Club Demo', 'Live demo of the robots built this semester.', 'Academic', 12,
         '13:00', '15:00', 'Lecture Hall A', 'PENDING_APPROVAL'
) AS e;