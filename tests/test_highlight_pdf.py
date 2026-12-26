import sys
import tempfile
import unittest
from pathlib import Path
import fitz
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'scripts'))
from highlight_pdf import highlight

class HighlightTest(unittest.TestCase):
    def test_highlight(self):
        with tempfile.TemporaryDirectory() as folder:
            source = Path(folder) / 'source.pdf'
            output = Path(folder) / 'output.pdf'
            with fitz.open() as doc:
                for _ in range(2):
                    doc.new_page().insert_text((72, 72), 'Evidence materi yang valid.')
                doc.save(source)
            original = source.read_bytes()
            ref = {'quote': 'Evidence materi yang valid.', 'pages': [2]}
            self.assertEqual(highlight(source, output, [ref, ref]), 1)
            self.assertEqual(source.read_bytes(), original)
            with fitz.open(output) as doc:
                self.assertEqual(len(list(doc[0].annots())), 0)
                self.assertEqual(len(list(doc[1].annots())), 1)
            self.assertEqual(highlight(source, Path(folder) / 'none.pdf', [{'quote': 'Tidak ada', 'pages': [1, 99]}]), 0)
            self.assertFalse((Path(folder) / 'none.pdf').exists())

if __name__ == '__main__':
    unittest.main()
