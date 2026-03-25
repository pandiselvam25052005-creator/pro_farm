function loadPage(page){
    fetch("pages/" + page + ".php")
    .then(res => res.text())
    .then(data => {
        document.getElementById("content").innerHTML = data;
    });
}
