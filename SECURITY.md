# Security Policy

## Supported versions

ws281x is pre-1.0. No 0.x release receives security fixes or advisories; fixes land in the
next release line. Security support starts with 1.0.

| Version | Security fixes |
|---------|----------------|
| < 1.0   | No             |

## Reporting a vulnerability

Please don't open a public issue for a security problem.

Report it privately through GitHub: the **Report a vulnerability** button on this repository's
**Security** tab. If that isn't available, email **info@projectsaturnstudios.com**.

Include what you found, the affected version, the adapter and hardware in use, and steps to
reproduce. Reports are read and weighed for the release line in development; before 1.0 there is
no response-time commitment.

## Security model

ws281x is plain PHP. It writes light data through the SPI transport `scrapyard-io/framework`
hands it, and holds no native code of its own. What a PHP process may touch is decided below it:
the adapter (`microscrap/scrapyard-linux` over ext-chardev, `microscrap/scrapyard-ftdi` over
ext-ftdi) and the operating system's permissions on the SPI or USB device. Grant those through
device groups or udev rules scoped to the hardware, not by running PHP as root.

- **Configuration is trusted input.** `conjure()` connects whatever bus and chip select the
  `circuits.ws281x` config names and clocks that chip select at the lights' data rate times their
  encoding. Keep that config under the app's control: a wrong bus sends light data to another
  device's data line.
- **Writes are checked.** Light numbers, colors and settings outside their ranges throw before
  anything is written, a shared bus in another SPI mode or bit order is refused, and a refused or
  short bus write throws instead of being ignored.
- **Picture bytes are counted, not read.** A picture must fill the lights exactly; what the bytes
  say is not checked.
- **Memory is read only through `transmitFrom()`.** It copies the spans it is given into a buffer of its own with ext-posi's `memcpy()`, which trusts the source address: the caller vouches that each span is readable memory of this process. The lights answer nothing.

A report is in scope when this package writes a frame it was not asked to, or lets a well-formed
call leave the lights in a state its configuration does not describe. Weaknesses in an adapter or
extension belong to that package's own policy.
