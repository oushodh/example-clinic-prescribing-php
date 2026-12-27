<h1>Write a prescription</h1>
<p>The prescriber decides. This page only lists medicines. Use a made-up patient reference, never a real name or number.</p>
<noscript><p class="notice">This page needs JavaScript.</p></noscript>
<form class="card pad" id="prescription">
    <div class="field">
        <label for="patient">Patient reference</label>
        <input id="patient" maxlength="100" autocomplete="off" required>
    </div>
    <div class="field combo" id="search" data-search="/search">
        <label for="medicine">Add a medicine</label>
        <input id="medicine" type="text" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="medicine-list" aria-describedby="medicine-status" autocomplete="off" spellcheck="false" maxlength="100">
        <ul id="medicine-list" role="listbox" aria-label="Medicines" hidden></ul>
        <p class="hint" id="medicine-status" role="status">Type at least 3 letters of a brand, a generic name or a manufacturer.</p>
    </div>
    <div id="lines"></div>
    <button class="button" type="submit">Save the prescription</button>
    <p class="hint bad" id="save-status" role="status"></p>
</form>
