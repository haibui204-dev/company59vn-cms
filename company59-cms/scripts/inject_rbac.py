import re, glob

files = glob.glob("app/Http/Controllers/Admin/*.php")
for f in files:
    s = open(f, encoding='utf-8').read()
    if "function bulk" not in s:
        continue
    if "use App\\Traits\\AuthorizesDestructiveActions;" not in s:
        s = s.replace("use App\\Http\\Controllers\\Controller;\n",
                      "use App\\Http\\Controllers\\Controller;\nuse App\\Traits\\AuthorizesDestructiveActions;\n", 1)
    if "use AuthorizesDestructiveActions;" not in s:
        s = re.sub(r"(class \w+ extends \w+\n\{\n)", r"\1    use AuthorizesDestructiveActions;\n", s, count=1)
    def repl(m):
        return m.group(0) + "        $this->authorizeDestructive();\n"
    s = re.sub(r"(public function bulk(?:Delete|Status|Category)\([^)]*\)[^\n]*\n\s*\{\n)", repl, s)
    open(f,"w", encoding='utf-8').write(s)
print("done")
