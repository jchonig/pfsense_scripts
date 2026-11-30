# pfsense_scripts - Support scripts for pfSense routing software

[pfSense](https://www.pfsense.org/) support scripts and patches

## Patches

Patches in [`patches/`](patches/) are applied with the System Patches
package (**System > Patches**). It is installed by default on pfSense
Plus 26.03 and later and pfSense CE 2.9.0 and later, and is available
from the package manager on older versions.

To install a patch:

1. Go to **System > Patches** and click **Add New Patch**.
2. Give it a description, and paste the raw GitHub URL of the patch
   file into **URL/Commit ID**, or paste the patch text itself.
3. Set **Path Strip** to `2` and **Base Directory** to `/`.
4. Save, click **Fetch** if you used a URL, then **Test** and
   **Apply**.

Each patch is made against the pfSense CE commit named in its header.
It may not apply to other versions, including pfSense Plus; use
**Test** before **Apply**. Re-check patches after every upgrade.

### ntfy-notifications.diff - ntfy notifications

Adds [ntfy](https://ntfy.sh/) as a notification method alongside
SMTP, Telegram, Pushover and Slack. Every notice pfSense sends
remotely, such as gateway alarms and certificate expiry, is published
to an ntfy topic.

After applying it, configure it in **System > Advanced >
Notifications**, section **ntfy**:

| Setting          | Description                                         |
|------------------|-----------------------------------------------------|
| Enable ntfy      | Send notifications to ntfy                          |
| Server URL       | ntfy server base URL; empty means `https://ntfy.sh` |
| Topic            | Topic to publish to: letters, digits, `-`, `_`      |
| Access Token     | Optional `tk_...` token for protected topics        |
| Message Priority | ntfy priority 1 (min) to 5 (max); default 3         |

Messages are titled with the firewall's `hostname.domain`. Topics on
ntfy.sh are public unless reserved, so use a hard-to-guess name or a
token. Use **Test ntfy Settings** to send a test message; it uses the
last saved settings.

The settings are stored in `config.xml` under `notifications/ntfy`.
The Netgate Nexus GUI and API do not know about them.

## Development

`make test` applies the ntfy patch to the pinned pfSense CE source,
lints the patched PHP, and tests the ntfy notifier against a local
ntfy server. `make lint` runs markdownlint. Both run in Docker.

## Archive

Scripts for hardware that is no longer supported are kept in
[`archive/`](archive/) for reference:

- `gw_leds` - set the LEDs on the SG-3100 (now end of life) to
  indicate the status of WAN links.
