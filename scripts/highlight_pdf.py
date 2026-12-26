import json
import sys
from pathlib import Path

import fitz


def highlight(source, destination, references):
    count = 0
    seen = set()
    with fitz.open(source) as document:
        for reference in references:
            quote = reference['quote']
            if not isinstance(quote, str) or not quote.strip():
                continue
            for number in reference['pages']:
                if not isinstance(number, int) or not 1 <= number <= len(document):
                    continue
                key = (number, quote)
                if key in seen:
                    continue
                seen.add(key)
                page = document[number - 1]
                matches = page.search_for(quote, quads=True)
                if not matches:
                    continue
                annotation = page.add_highlight_annot(matches)
                annotation.set_colors(stroke=(1, 0.85, 0.15))
                annotation.update(opacity=0.45)
                count += 1
        if count:
            document.save(destination, garbage=3, deflate=True)
    return count


if __name__ == '__main__':
    references = json.load(sys.stdin)
    print(highlight(Path(sys.argv[1]), Path(sys.argv[2]), references))
