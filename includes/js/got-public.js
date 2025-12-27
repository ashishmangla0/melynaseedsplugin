jQuery(function ($) {
  $('#got-search-btn').on('click', function () {
    const term = $('#got-search-term').val().trim();
    if (!term) return alert('Please enter a search term');

    $('#got-results').html(`<p>Result found for: <strong>${term}</strong></p>`);
    $('#got-save-btn').show();

    sessionStorage.setItem('gotData', JSON.stringify({ term }));
  });

  $('#got-save-btn').on('click', function () {
    const data = sessionStorage.getItem('gotData');
    if (!data) return alert('Nothing to save');

    $.post(GOT.ajaxUrl, {
      action: 'got_save_data',
      nonce: GOT.nonce,
      data: JSON.parse(data),
    }).done((res) => {
      alert(res.success ? 'Data saved!' : 'Save failed');
      sessionStorage.removeItem('gotData');
    });
  });
});
