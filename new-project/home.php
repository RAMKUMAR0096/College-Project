<?php
session_start();

// For demo/testing, you can uncomment below line to simulate a logged-in user
// $_SESSION['user'] = ['id' => 1, 'email' => 'test@example.com', 'name' => 'Test User'];

if (!isset($_SESSION['user'])) {
    die("You must be logged in to access this page.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Offline Code Editor</title>
  <style>
    body {
      margin: 0; font-family: Arial, sans-serif; height: 100vh; display: flex; flex-direction: column;
    }
    header {
      background: #222; color: white; padding: 10px;
      display: flex; align-items: center; justify-content: space-between;
    }
    header h1 {
      font-size: 18px; margin: 0;
    }
    header .controls {
      display: flex; gap: 10px; align-items: center;
    }
    button, select {
      padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer;
    }
    main {
      flex: 1; display: grid; grid-template-columns: 1fr 1fr 1fr;
      grid-template-rows: 1fr 40%; grid-template-areas:
        "html css js"
        "preview preview preview";
    }
    .editor {
      display: flex; flex-direction: column; border-right: 1px solid #444;
    }
    .editor label {
      padding: 5px; font-weight: bold; background: #333; color: white;
    }
    textarea {
      flex: 1; border: none; resize: none; padding: 10px;
      font-family: monospace; font-size: 14px; outline: none;
      background: #1e1e1e; color: #f5f5f5;
    }
    iframe {
      width: 100%; height: 100%; border: none; background: white;
    }
    .preview {
      grid-area: preview; display: flex; flex-direction: column;
    }
    .preview label {
      padding: 5px; font-weight: bold; background: #333; color: white;
    }
  </style>
</head>
<body class="dark">
  <header>
    <h1>Offline Code Editor</h1>
    <div class="controls">
      <button onclick="runCode()">Run</button>
      <button onclick="resetCode()">Reset</button>
      <button onclick="openInNewTab()">Open in New Tab</button>
      <button onclick="saveCode()">Save</button>
      <select id="themeSelector" onchange="changeTheme(this.value)">
        <option value="dark">Dark</option>
        <option value="light">Light</option>
        <option value="monokai">Monokai</option>
        <option value="dracula">Dracula</option>
        <option value="solarized">Solarized</option>
        <option value="nord">Nord</option>
      </select>
    </div>
  </header>

  <main>
    <div class="editor" style="grid-area: html;">
      <label>HTML</label>
      <textarea id="htmlEditor" placeholder="Write HTML here..."></textarea>
    </div>
    <div class="editor" style="grid-area: css;">
      <label>CSS</label>
      <textarea id="cssEditor" placeholder="Write CSS here..."></textarea>
    </div>
    <div class="editor" style="grid-area: js;">
      <label>JavaScript</label>
      <textarea id="jsEditor" placeholder="Write JavaScript here..."></textarea>
    </div>
    <div class="preview">
      <label>Live Preview</label>
      <iframe id="preview"></iframe>
    </div>
  </main>

  <script>
    const htmlEditor = document.getElementById("htmlEditor");
    const cssEditor = document.getElementById("cssEditor");
    const jsEditor = document.getElementById("jsEditor");
    const preview = document.getElementById("preview");

    // Helper to escape closing script tags inside JS code to prevent breaking srcdoc/new tab
    function safeScriptTag(jsCode) {
      return jsCode.replace(/<\/script>/gi, '<\\/script>');
    }

    function runCode() {
      const html = htmlEditor.value;
      const css = `<style>${cssEditor.value}</style>`;
      const js = `<script>${safeScriptTag(jsEditor.value)}<\/script>`;
      const code = html + css + js;
      preview.srcdoc = code;
    }

    function resetCode() {
      htmlEditor.value = "";
      cssEditor.value = "";
      jsEditor.value = "";
      preview.srcdoc = "";
    }

    function openInNewTab() {
      const html = htmlEditor.value;
      const css = `<style>${cssEditor.value}</style>`;
      const js = `<script>${safeScriptTag(jsEditor.value)}<\/script>`;
      const code = html + css + js;
      const newTab = window.open();
      newTab.document.open();
      newTab.document.write(code);
      newTab.document.close();
    }

    function changeTheme(theme) {
      document.body.className = theme;
      localStorage.setItem("editorTheme", theme);
    }

    // Load saved theme
    const savedTheme = localStorage.getItem("editorTheme") || "dark";
    document.body.className = savedTheme;
    document.getElementById("themeSelector").value = savedTheme;

    // Save code to backend (adjust URL and backend implementation accordingly)
    async function saveCode() {
      const data = {
        html: htmlEditor.value,
        css: cssEditor.value,
        js: jsEditor.value
      };

      try {
        const response = await fetch('save_code.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(data),
        });

        const result = await response.json();
        alert(result.message || 'Save status unknown');
      } catch (error) {
        alert('Failed to save code: ' + error.message);
      }
    }

    // Auto-close pairs and indent
    function autoClose(event, editor, pairs) {
      const { value, selectionStart: start, selectionEnd: end } = editor;
      const char = event.data;

      if (!char) return;

      // Auto-close pairs like (), {}, [], "", '', ``
      if (pairs[char]) {
        const closeChar = pairs[char];
        const before = value.slice(0, start);
        const after = value.slice(end);
        editor.value = before + char + closeChar + after;
        editor.selectionStart = editor.selectionEnd = start + 1;
        event.preventDefault?.();
      }

      // Auto-indent after newline and {
      if (char === "\n") {
        const lineStart = value.lastIndexOf("\n", start - 2) + 1;
        const prevLine = value.slice(lineStart, start).trim();
        const matches = value.slice(lineStart, start).match(/^(\s*)/);
        const newIndent = matches ? matches[1] : "";
        const indent = "  ";

        if (prevLine.endsWith("{")) {
          const insertion = "\n" + newIndent + indent + "\n" + newIndent;
          editor.value = value.slice(0, start) + insertion + value.slice(end);
          editor.selectionStart = editor.selectionEnd = start + indent.length + 1;
          event.preventDefault?.();
        }
      }
    }

    // Setup editor features: auto-close tags/pairs, indent, tab key support
    function setupEditorFeatures(editor, type = "html") {
      const pairs = {
        "(": ")",
        "{": "}",
        "[": "]",
        '"': '"',
        "'": "'",
        "`": "`"
      };

      if (type === "html") {
        editor.addEventListener("input", (e) => {
          const val = editor.value;
          const cursor = editor.selectionStart;

          // Auto-close HTML tags (except self-closing tags)
          if (e.inputType === "insertText" && e.data === ">") {
            const before = val.substring(0, cursor);
            const match = before.match(/<([a-zA-Z0-9]+)([^>]*)>$/);
            if (match) {
              const tag = match[1];
              const selfClosing = ["area","base","br","col","embed","hr","img","input","link","meta","param","source","track","wbr"];
              if (!selfClosing.includes(tag.toLowerCase())) {
                const after = val.substring(cursor);
                editor.value = before + `</${tag}>` + after;
                editor.selectionStart = editor.selectionEnd = cursor;
              }
            }
          }

          autoClose(e, editor, pairs);
        });
      } else {
        editor.addEventListener("beforeinput", (e) => {
          if (e.inputType === "insertText") {
            autoClose(e, editor, pairs);
          }
        });
      }

      // Tab inserts 2 spaces
      editor.addEventListener("keydown", function (e) {
        if (e.key === "Tab") {
          e.preventDefault();
          const start = editor.selectionStart;
          const end = editor.selectionEnd;
          editor.value = editor.value.substring(0, start) + "  " + editor.value.substring(end);
          editor.selectionStart = editor.selectionEnd = start + 2;
        }
      });
    }

    setupEditorFeatures(htmlEditor, "html");
    setupEditorFeatures(cssEditor, "css");
    setupEditorFeatures(jsEditor, "js");

    //load code
    async function loadCode() {
  try {
    const response = await fetch('load_code.php');
    const result = await response.json();
    if (result.success) {
      const { html, css, js } = result.code;
      htmlEditor.value = html || '';
      cssEditor.value = css || '';
      jsEditor.value = js || '';
      runCode();  // Optional: auto-run loaded code
    } else {
      alert(result.message || 'Failed to load saved code');
    }
  } catch (err) {
    alert('Error loading saved code: ' + err.message);
  }
}

// Call loadCode when page loads
window.addEventListener('DOMContentLoaded', loadCode);

  </script>
</body>
</html>
