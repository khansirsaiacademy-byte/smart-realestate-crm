define('smart-suite:views/sr-project/detail', ['views/detail'], function (Dep) {

    return Dep.extend({

        setup: function () {
            Dep.prototype.setup.call(this);

            if (this.model && this.model.id && this.menu && this.menu.buttons) {
                this.menu.buttons.push({
                    label: 'Gantt',
                    name: 'gantt',
                    link: '#SrProject/gantt?id=' + this.model.id
                });
            }
        },
    });
});
