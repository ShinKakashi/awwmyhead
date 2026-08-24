-- Run this once in phpMyAdmin (select the egradepro database first)
-- AI Tutorial Recommender: optional YouTube Data API v3 key.
--
-- WITHOUT a key: students who fail still get an academic warning popup with
-- "Open tutorials" buttons linking to YouTube searches tailored per subject.
--
-- WITH a key (free from https://console.cloud.google.com -> enable
-- "YouTube Data API v3" -> create API key): actual tutorial videos are
-- embedded directly inside the popup.

INSERT INTO system_settings (setting_key, setting_value, setting_group, description)
VALUES ('youtube_api_key', '', 'ai', 'YouTube Data API v3 key used by the AI Tutorial Recommender')
ON DUPLICATE KEY UPDATE description = VALUES(description);
