#!/usr/bin/env python3
"""Render a static education-partner review page from its configuration."""

import html
import json
import re
import sys
from pathlib import Path


def main():
    if len(sys.argv) != 2:
        raise SystemExit("Usage: python3 education/render_partner.py education/study-active.json")

    config_path = Path(sys.argv[1])
    config = json.loads(config_path.read_text(encoding="utf-8"))
    if config["freeSignupUrl"] is not None or config["growSignupUrl"] is not None:
        raise SystemExit("Signup routes require approved conversion and referral implementation.")

    template = (config_path.parent / config["template"]).read_text(encoding="utf-8")
    keys = set(re.findall(r"{{([A-Za-z][A-Za-z0-9]*)}}", template))
    for key in keys:
        value = config[key]
        if value is None or isinstance(value, (dict, list, bool)):
            raise SystemExit(f"Invalid template value: {key}")
        template = template.replace("{{" + key + "}}", html.escape(str(value), quote=True))

    (config_path.parent / config["output"]).write_text(template, encoding="utf-8")


if __name__ == "__main__":
    main()
